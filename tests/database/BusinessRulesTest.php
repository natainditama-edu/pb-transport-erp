<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\Rbac;
use App\Services\RentalService;
use App\Services\RoleService;
use App\Services\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Runs the real migrations and the full sample seeder, then checks the rules added for
 * role management, self-service accounts and partner PO cancellation.
 *
 * @internal
 */
final class BusinessRulesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;
    protected $seedOnce    = false;

    private static string $photoDir;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // The seeder writes and purges ID photos: keep that away from the real writable/uploads.
        self::$photoDir = sys_get_temp_dir() . '/pb-test-identity-' . bin2hex(random_bytes(4));
        $_SERVER['storage.identityPhotoDir'] = self::$photoDir;
    }

    public static function tearDownAfterClass(): void
    {
        array_map('unlink', glob(self::$photoDir . '/*') ?: []);
        @rmdir(self::$photoDir);
        unset($_SERVER['storage.identityPhotoDir']);
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Rbac::clearCache();
    }

    public function testSeederPhotosStayOutOfTheRealUploadFolder(): void
    {
        $this->assertNotSame(WRITEPATH . 'uploads/identity', config('Storage')->identityPhotoDir);
        $this->assertCount(3, glob(self::$photoDir . '/*.jpg'));
    }

    public function testSeederCoversEveryReachableStatusAndBalances(): void
    {
        $orderStatuses = array_column($this->db->table('rental_orders')->select('status')->distinct()->get()->getResultArray(), 'status');
        sort($orderStatuses);
        $this->assertSame(['AWAITING_DP', 'CANCELLED', 'CLOSED', 'CONFIRMED', 'IN_TRIP', 'RETURNED'], $orderStatuses);

        $poStatuses = array_column($this->db->table('partner_pos')->select('status')->distinct()->get()->getResultArray(), 'status');
        sort($poStatuses);
        $this->assertSame(['APPROVED', 'CANCELLED', 'CLOSED', 'DRAFT', 'UNIT_RECEIVED'], $poStatuses);

        $totals = $this->db->table('journal_items')->selectSum('debit')->selectSum('credit')->get()->getRowArray();
        $this->assertEqualsWithDelta((float) $totals['debit'], (float) $totals['credit'], 0.001);
    }

    public function testPermissionsComeFromTheDatabase(): void
    {
        $this->assertTrue(Rbac::can('sales.create', 'SALES_ADMIN'));
        $this->assertFalse(Rbac::can('finance.verify_dp', 'SALES_ADMIN'));
        $this->assertTrue(Rbac::can('roles.manage', 'OWNER'));
        $this->assertFalse(Rbac::can('users.manage', 'OPERATIONAL_MANAGER'));

        $salesId = (int) $this->db->table('roles')->where('role_name', 'SALES_ADMIN')->get()->getRow()->id;
        (new RoleService())->updateRole($salesId, 'Admin loket', ['sales.view', 'finance.verify_dp', 'not.a.real.permission'], 1);

        $this->assertTrue(Rbac::can('finance.verify_dp', 'SALES_ADMIN'));
        $this->assertFalse(Rbac::can('sales.create', 'SALES_ADMIN'));
        $this->assertSame(0, $this->db->table('permissions')->where('code', 'not.a.real.permission')->countAllResults());
    }

    public function testOwnerRoleCannotBeEditedAndSystemRolesCannotBeDeleted(): void
    {
        $roles = new RoleService();

        $this->expectException(DomainException::class);
        $roles->updateRole(1, 'x', [], 1);
    }

    public function testCustomRoleLifecycle(): void
    {
        $roles = new RoleService();
        $id    = $roles->createRole('warehouse_staff', 'Gudang', ['fleet.view'], 1);

        $this->assertSame(['fleet.view'], $roles->permissionCodes($id));
        $this->assertSame('Warehouse Staff', Rbac::roleLabel('WAREHOUSE_STAFF'));

        $roles->deleteRole($id, 1);
        $this->assertSame(0, $this->db->table('role_permissions')->where('role_id', $id)->countAllResults());

        $this->expectException(DomainException::class);
        $roles->deleteRole(3, 1); // built-in SALES_ADMIN
    }

    public function testPasswordChangeRequiresCurrentPasswordAndPolicy(): void
    {
        $users = new UserService();

        try {
            $users->changeOwnPassword(3, 'wrong-password', 'Sanur-Kuta-2026!');
            $this->fail('Wrong current password must be rejected.');
        } catch (DomainException) {
        }

        try {
            $users->changeOwnPassword(3, 'password', 'short');
            $this->fail('Short password must be rejected.');
        } catch (DomainException) {
        }

        try {
            $users->changeOwnPassword(3, 'password', 'my-sales_kadek-pass');
            $this->fail('Password containing the username must be rejected.');
        } catch (DomainException) {
        }

        $users->changeOwnPassword(3, 'password', 'Sanur-Kuta-2026!');
        $hash = $this->db->table('users')->where('id', 3)->get()->getRow()->password_hash;
        $this->assertTrue(password_verify('Sanur-Kuta-2026!', $hash));
    }

    public function testAdminCannotLockThemselvesOutAndUsernamesStayUnique(): void
    {
        $users = new UserService();

        try {
            $users->updateAccess(1, 1, false, 1);
            $this->fail('Self deactivation must be rejected.');
        } catch (DomainException) {
        }

        $created = $users->createUser(['username' => 'Fleet_Komang', 'full_name' => 'I Komang', 'phone_number' => '0812', 'role_id' => 4], 1);
        $this->assertSame('fleet_komang', $this->db->table('users')->where('id', $created['id'])->get()->getRow()->username);
        $this->assertGreaterThanOrEqual(20, strlen($created['password']));

        $this->expectException(DomainException::class);
        $users->updateProfile(2, ['username' => 'fleet_komang', 'full_name' => 'X', 'phone_number' => '1']);
    }

    public function testCancelPartnerPoWithReplacementCopiesItems(): void
    {
        $po = $this->db->table('partner_pos')->where('status', 'APPROVED')->get()->getRowArray();

        $newId = (new RentalService())->cancelPartnerPo((int) $po['id'], 'Unit mitra rusak', 1, 2);

        $old = $this->db->table('partner_pos')->where('id', $po['id'])->get()->getRowArray();
        $new = $this->db->table('partner_pos')->where('id', $newId)->get()->getRowArray();
        $this->assertSame('CANCELLED', $old['status']);
        $this->assertSame('Unit mitra rusak', $old['cancel_reason']);
        $this->assertNotNull($old['cancelled_at']);
        $this->assertSame('DRAFT', $new['status']);
        $this->assertSame((int) $po['rental_order_id'], (int) $new['rental_order_id']);
        $this->assertSame(
            $this->db->table('partner_po_items')->where('partner_po_id', $po['id'])->countAllResults(),
            $this->db->table('partner_po_items')->where('partner_po_id', $newId)->countAllResults()
        );
    }

    public function testReceivedPoCannotBeCancelled(): void
    {
        $po = $this->db->table('partner_pos')->where('status', 'UNIT_RECEIVED')->get()->getRowArray();

        $this->expectException(DomainException::class);
        (new RentalService())->cancelPartnerPo((int) $po['id'], 'Coba batal', null, 2);
    }

    public function testSalesAdminCannotOpenRoleManagement(): void
    {
        $result = $this->withSession(['is_logged_in' => true, 'user_id' => 3, 'role_name' => 'SALES_ADMIN'])
            ->get('settings/roles');

        $result->assertRedirectTo(base_url('dashboard'));
    }

    public function testDeactivatedUserIsSignedOutOnNextRequest(): void
    {
        // User 6 (sales_wayan) is seeded inactive; a session left over from before must not work.
        $result = $this->withSession(['is_logged_in' => true, 'user_id' => 6, 'role_name' => 'SALES_ADMIN'])
            ->get('dashboard');

        $result->assertRedirectTo(base_url('login'));
    }

    public function testRoleChangeAppliesWithoutNewLogin(): void
    {
        // Session still says OWNER, but the database now says FINANCE: FINANCE has no users.manage.
        $this->db->table('users')->where('id', 1)->update(['role_id' => 5]);

        $result = $this->withSession(['is_logged_in' => true, 'user_id' => 1, 'role_name' => 'OWNER'])
            ->get('settings/users');

        $result->assertRedirectTo(base_url('dashboard'));
    }
}
