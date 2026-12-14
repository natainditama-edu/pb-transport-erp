<?php

namespace App\Controllers;

use App\Models\AccountingJournalModel;
use App\Models\AccountModel;
use App\Models\AccountPaymentModel;
use App\Models\JournalEntryModel;
use App\Services\AccountingService;
use DomainException;

class Accounting extends BaseController
{
    public function journals()
    {
        $journalCode = trim((string) $this->request->getGet('journal'));

        return view('accounting/journals', $this->viewData([
            'title'           => t('accounting.journals_title'),
            'entries'         => model(JournalEntryModel::class)->listWithJournal($journalCode),
            'journals'        => model(AccountingJournalModel::class)->listActiveOrdered(),
            'selectedJournal' => strtoupper($journalCode),
        ]));
    }

    public function createJournal()
    {
        return view('accounting/create_journal', $this->viewData([
            'title'    => t('accounting.create_entry_title'),
            'journals' => model(AccountingJournalModel::class)->listActiveOrdered(),
            'accounts' => model(AccountModel::class)->listActiveOrdered(),
        ]));
    }

    public function storeJournal()
    {
        $this->normalizeNumericPost(['debit', 'credit']);

        $error = $this->firstValidationError([
            'journal_code' => 'required|max_length[10]',
            'entry_date'   => 'required|valid_date[Y-m-d]',
            'memo'         => 'required|max_length[255]',
        ]);
        if ($error !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        try {
            $res = (new AccountingService())->postManualEntry($this->request->getPost(), $this->actorId());
            return redirect()->to(base_url('accounting/journals/show/' . $res['entry_id']))
                ->with('success', t('accounting.msg_entry_posted', [$res['entry_number']]));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function showJournal(int $id)
    {
        $entries = model(JournalEntryModel::class);
        $entry   = $entries->findDetailWithJournal($id);

        if (! $entry) {
            return redirect()->to(base_url('accounting/journals'))->with('error', t('accounting.err_entry_not_found'));
        }

        return view('accounting/journal_detail', $this->viewData([
            'title' => t('accounting.entry_detail_prefix') . ' ' . $entry['entry_number'],
            'entry' => $entry,
            'items' => $entries->getItemsWithAccount($id),
        ]));
    }

    public function coa()
    {
        $accountId = max(0, (int) $this->request->getGet('account_id'));
        $accounts  = model(AccountModel::class);

        return view('accounting/coa', $this->viewData([
            'title'             => t('accounting.coa_title'),
            'trialBalance'      => $accounts->getTrialBalance(),
            'selectedAccountId' => $accountId,
            'ledgerLines'       => model(JournalEntryModel::class)->listLedgerLines($accountId),
        ]));
    }

    public function payments()
    {
        $type = strtoupper(trim((string) $this->request->getGet('type')));

        return view('accounting/payments', $this->viewData([
            'title'        => t('accounting.payments_title'),
            'payments'     => model(AccountPaymentModel::class)->listAllWithJournal($type),
            'selectedType' => $type,
        ]));
    }

    public function reports()
    {
        $statements = model(AccountModel::class)->getFinancialStatements();

        return view('accounting/reports', $this->viewData(array_merge(
            ['title' => t('accounting.reports_title')],
            $statements
        )));
    }
}
