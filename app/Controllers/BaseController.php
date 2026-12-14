<?php

namespace App\Controllers;

use App\Libraries\Rbac;
use App\Models\RentalOrderModel;
use App\Models\TripDispatchModel;
use App\Models\VehicleModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;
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
        return preg_replace('/[^\d-]/', '', $trimmed) ?? '';
    }

    /**
     * Validate the current POST payload; return the first error message or null when valid.
     *
     * @param array<string, string> $rules
     */
    protected function firstValidationError(array $rules): ?string
    {
        $data = (array) $this->request->getPost();

        // Give every field a translated label so messages read "Plate is required", not "police_number".
        $labelled = [];
        foreach ($rules as $field => $rule) {
            $labelKey         = 'fields.' . $field;
            $label            = t($labelKey);
            $labelled[$field] = [
                'label' => $label === 'App.' . $labelKey ? $field : $label,
                'rules' => $rule,
            ];
        }

        if ($this->validateData($data, $labelled)) {
            return null;
        }

        $errors = $this->validator->getErrors();
        return (string) reset($errors);
    }

    /**
     * Safely redirect to a relative internal `return_to` path when supplied, preventing open redirects.
     */
    protected function redirectToReturnOr(string $fallbackPath): RedirectResponse
    {
        $returnTo = trim((string) $this->request->getPost('return_to'));
        if (
            $returnTo !== ''
            && ! str_contains($returnTo, '://')
            && ! str_starts_with($returnTo, '//')
            && preg_match('/^[a-zA-Z0-9\/_\-?=&]+$/', $returnTo) === 1
        ) {
            return redirect()->to(base_url(ltrim($returnTo, '/')));
        }

        return redirect()->to(base_url(ltrim($fallbackPath, '/')));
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

        if (Rbac::canAny(['sales.view', 'finance.verify_dp'])) {
            $badges['pending_dp'] = model(RentalOrderModel::class)->countPendingDp();
        }
        if (Rbac::can('fleet.view')) {
            $badges['active_trips']   = model(TripDispatchModel::class)->countActiveTrips();
            $badges['service_alerts'] = model(VehicleModel::class)->countUpcomingMaintenanceAlerts();
        }

        return array_merge(['navBadges' => $badges], $data);
    }
}
