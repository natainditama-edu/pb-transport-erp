<?php

namespace App\Controllers;

use App\Libraries\Rbac;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'rbac', 'pb_security', 'i18n'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function actorId(): int
    {
        return (int) session()->get('user_id');
    }

    /**
     * Strip thousand-grouping separators from formatted numeric POST inputs before validation.
     *
     * @param list<string> $fields
     */
    protected function normalizeNumericPost(array $fields): void
    {
        $post = $this->request->getPost();
        if (! is_array($post)) {
            return;
        }

        foreach ($fields as $field) {
            if (! array_key_exists($field, $post)) {
                continue;
            }
            if (is_array($post[$field])) {
                foreach ($post[$field] as $idx => $val) {
                    $post[$field][$idx] = self::stripThousandSeparators((string) $val);
                }
            } else {
                $post[$field] = self::stripThousandSeparators((string) $post[$field]);
            }
        }

        $_POST = $post;
        $this->request->setGlobal('post', $post);
    }

    public static function stripThousandSeparators(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }
        // Remove currency symbols, spaces, dots, and commas used as integer grouping in IDR/KM/Qty inputs.
        $digits = preg_replace('/[^\d-]/', '', $trimmed) ?? '';
        return $digits;
    }

    /**
     * Validate the current POST payload; return the first error message or null when valid.
     *
     * @param array<string, string> $rules
     */
    protected function firstValidationError(array $rules): ?string
    {
        $data = (array) $this->request->getPost();
        if ($this->validateData($data, $rules)) {
            return null;
        }

        $errors = $this->validator->getErrors();
        return (string) reset($errors);
    }

    /**
     * Shared view context. Sidebar counters load only for roles allowed to act on them.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function viewData(array $data): array
    {
        $badges = ['pending_dp' => 0, 'active_trips' => 0, 'service_alerts' => 0];

        if (Rbac::can('finance.verify_dp')) {
            $badges['pending_dp'] = model(RentalOrderModel::class)->countPendingDp();
        }
        if (Rbac::can('fleet.view')) {
            $badges['active_trips']   = model(TripDispatchModel::class)->countActiveTrips();
            $badges['service_alerts'] = model(VehicleModel::class)->countUpcomingMaintenanceAlerts();
        }

        return array_merge(['navBadges' => $badges], $data);
    }
}
