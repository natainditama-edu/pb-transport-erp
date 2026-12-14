<?php

namespace App\Commands;

use App\Libraries\PasswordGenerator;
use App\Models\ActivityLogModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Replaces a staff password with a new random one and prints it once.
 * Only the bcrypt hash is stored; the plain password is never logged.
 */
class ResetUserPassword extends BaseCommand
{
    protected $group       = 'PB Transport';
    protected $name        = 'user:password';
    protected $description = 'Set a new random password for one user or for all users.';
    protected $usage       = 'user:password [username] [--all]';
    protected $arguments   = ['username' => 'Username to reset, e.g. owner_putu'];
    protected $options     = ['--all' => 'Reset every user account'];

    public function run(array $params)
    {
        $db       = db_connect();
        $username = trim((string) ($params[0] ?? ''));
        $all      = CLI::getOption('all') !== null || array_key_exists('all', $params);

        if ($username === '' && ! $all) {
            CLI::error('Give a username or --all. Example: php spark user:password owner_putu');

            return EXIT_USER_INPUT;
        }

        $builder = $db->table('users')->select('id, username')->orderBy('id', 'ASC');
        if (! $all) {
            $builder->where('username', $username);
        }
        $users = $builder->get()->getResultArray();

        if ($users === []) {
            CLI::error("User '{$username}' not found.");

            return EXIT_USER_INPUT;
        }

        $rows = [];
        $db->transStart();
        foreach ($users as $user) {
            $password = PasswordGenerator::generate();
            $db->table('users')->where('id', $user['id'])->update([
                'password_hash' => PasswordGenerator::hash($password),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            ActivityLogModel::record('PASSWORD_RESET', 'users', (int) $user['id'], null, ['username' => $user['username']]);
            $rows[] = [$user['username'], $password];
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            CLI::error('Database update failed. No password was changed.');

            return EXIT_ERROR;
        }

        CLI::table($rows, ['Username', 'New password']);
        CLI::write('Save these passwords in a password manager now. They are not stored anywhere and will not be shown again.', 'yellow');

        return EXIT_SUCCESS;
    }
}
