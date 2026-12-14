<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Removes the trailing role note in brackets from staff names, e.g. "I Nyoman Suweta (Staf Garasi Sanur)".
 * The role is already shown as a badge, so the name keeps only the person's name.
 */
class StripRoleSuffixFromUserNames extends Migration
{
    public function up(): void
    {
        $users = $this->db->table('users')->select('id, full_name')->like('full_name', '(')->get()->getResultArray();

        foreach ($users as $user) {
            $clean = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', (string) $user['full_name']));
            if ($clean !== '' && $clean !== $user['full_name']) {
                $this->db->table('users')->where('id', $user['id'])->update(['full_name' => $clean]);
            }
        }
    }

    public function down(): void
    {
        // Data clean-up only; the removed notes are not restored.
    }
}
