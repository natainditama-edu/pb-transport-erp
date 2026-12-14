<?php

namespace App\Models;

use App\Libraries\Rbac;
use CodeIgniter\Model;

class CalendarEventModel extends Model
{
    protected $table      = 'rental_orders';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * Single source for event colours and the legend on the calendar page.
     * Key => [background, border, text, language key, permission that shows it].
     */
    public const LEGEND = [
        'order_pending'   => ['#8A4F00', '#8A4F00', '#FFFFFF', 'calendar.legend_order_pending', 'sales.view'],
        'order_confirmed' => ['#006E04', '#006E04', '#FFFFFF', 'calendar.legend_order_confirmed', 'sales.view'],
        'order_in_trip'   => ['#E31E24', '#E31E24', '#FFFFFF', 'calendar.legend_order_in_trip', 'sales.view'],
        'order_done'      => ['#6B6B6B', '#6B6B6B', '#FFFFFF', 'calendar.legend_order_done', 'sales.view'],
        'trip'            => ['#0B0B0B', '#0B0B0B', '#FFFFFF', 'calendar.legend_spk', 'fleet.view'],
        'partner_po'      => ['#FDB913', '#B88200', '#222222', 'calendar.legend_po', 'procurement.view'],
        'service'         => ['#1F4E8C', '#1F4E8C', '#FFFFFF', 'calendar.legend_maint', 'fleet.view'],
    ];

    public static function orderLegendKey(string $status): string
    {
        return match ($status) {
            'CONFIRMED'          => 'order_confirmed',
            'IN_TRIP'             => 'order_in_trip',
            'RETURNED', 'CLOSED' => 'order_done',
            default              => 'order_pending',
        };
    }

    /**
     * @return array{backgroundColor: string, borderColor: string, textColor: string}
     */
    private static function colors(string $key): array
    {
        [$bg, $border, $text] = self::LEGEND[$key];

        return ['backgroundColor' => $bg, 'borderColor' => $border, 'textColor' => $text];
    }

    /**
     * Build FullCalendar-compatible event objects within a requested ISO date window.
     *
     * @return list<array<string, mixed>>
     */
    public function listEventsInRange(string $startIso, string $endIso): array
    {
        $start = substr(str_replace('T', ' ', $startIso), 0, 10) . ' 00:00:00';
        $end   = substr(str_replace('T', ' ', $endIso), 0, 10) . ' 23:59:59';

        $events = [];

        if (Rbac::can('sales.view')) {
            $orders = $this->db->table('rental_orders ro')
                ->select('ro.id, ro.order_number, ro.start_datetime, ro.end_datetime, ro.status, c.name as customer_name')
                ->join('customers c', 'c.id = ro.customer_id')
                ->whereNotIn('ro.status', ['CANCELLED'])
                ->where('ro.start_datetime <=', $end)
                ->where('ro.end_datetime >=', $start)
                ->get()
                ->getResultArray();

            foreach ($orders as $ro) {
                $events[] = [
                    'id'              => 'order-' . $ro['id'],
                    'title'           => $ro['order_number'] . ' · ' . $ro['customer_name'],
                    'start'           => str_replace(' ', 'T', (string) $ro['start_datetime']),
                    'end'             => str_replace(' ', 'T', (string) $ro['end_datetime']),
                    'url'             => base_url('sales/orders/show/' . $ro['id']),
                    ...self::colors(self::orderLegendKey((string) $ro['status'])),
                ];
            }
        }

        if (Rbac::can('fleet.view')) {
            $spks = $this->db->table('trip_dispatches td')
                ->select('td.id, td.dispatch_number, td.departure_datetime, td.return_datetime, td.status, v.police_number, ro.end_datetime as planned_end')
                ->join('vehicles v', 'v.id = td.vehicle_id')
                ->join('rental_orders ro', 'ro.id = td.rental_order_id')
                ->where('td.departure_datetime <=', $end)
                ->get()
                ->getResultArray();

            foreach ($spks as $spk) {
                $endDt = (string) ($spk['return_datetime'] ?: $spk['planned_end']);
                if ($endDt < $start) {
                    continue;
                }
                $events[] = [
                    'id'              => 'spk-' . $spk['id'],
                    'title'           => $spk['dispatch_number'] . ' (' . $spk['police_number'] . ')',
                    'start'           => str_replace(' ', 'T', (string) $spk['departure_datetime']),
                    'end'             => str_replace(' ', 'T', $endDt),
                    'url'             => base_url('fleet/dispatches/show/' . $spk['id']),
                    ...self::colors('trip'),
                ];
            }

            $maintRows = $this->db->table('maintenance_logs ml')
                ->select('ml.id, ml.service_date, ml.service_type, ml.status, v.police_number')
                ->join('vehicles v', 'v.id = ml.vehicle_id')
                ->where('ml.service_date >=', substr($start, 0, 10))
                ->where('ml.service_date <=', substr($end, 0, 10))
                ->get()
                ->getResultArray();

            foreach ($maintRows as $m) {
                $events[] = [
                    'id'              => 'maint-' . $m['id'],
                    'title'           => status_label('MAINTENANCE') . ' · ' . $m['police_number'],
                    'start'           => (string) $m['service_date'],
                    'allDay'          => true,
                    'url'             => base_url('fleet/maintenance'),
                    ...self::colors('service'),
                ];
            }
        }

        if (Rbac::can('procurement.view')) {
            $pos = $this->db->table('partner_pos po')
                ->select('po.id, po.po_number, po.start_datetime, po.end_datetime, pv.vendor_name')
                ->join('partner_vendors pv', 'pv.id = po.vendor_id')
                ->whereNotIn('po.status', ['CANCELLED'])
                ->where('po.start_datetime <=', $end)
                ->where('po.end_datetime >=', $start)
                ->get()
                ->getResultArray();

            foreach ($pos as $po) {
                $events[] = [
                    'id'              => 'po-' . $po['id'],
                    'title'           => $po['po_number'] . ' · ' . $po['vendor_name'],
                    'start'           => str_replace(' ', 'T', (string) $po['start_datetime']),
                    'end'             => str_replace(' ', 'T', (string) $po['end_datetime']),
                    'url'             => base_url('procurement/orders/show/' . $po['id']),
                    ...self::colors('partner_po'),
                ];
            }
        }

        return $events;
    }
}
