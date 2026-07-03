<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\MerchantCustomer;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\SaveFilters;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\PendingInvoice;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateRangeFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectDropdownFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;

class DraftInvoicesDataTable extends DataTableComponent
{
    protected $model = QuickbookInvoice::class;

    public function bulkActions(): array
    {
        return [
            'export' => 'Export',
        ];
    }

    public function export()
    {
        $users = $this->getSelected();

        $this->clearSelected();

//        return Excel::download(new UsersExport($users), 'users.xlsx');
    }

    public function configure(): void
    {
        $this->tableName = 'draft-invoices-datatable';
        $this->setPrimaryKey('id');
//      $this->useComputedPropertiesDisabled();

        $this->setOfflineIndicatorStatus(false);
        $this->setOfflineIndicatorEnabled();
        $this->setSearchEnabled();
        $this->setSearchVisibilityEnabled();
        $this->setPerPageVisibilityEnabled();
        $this->setPerPageAccepted([10, 25, 50, 100]);
        $this->setDefaultSort('created_at', 'desc');

        $this->setFilterPopoverAttributes(
            [
                'class' => 'w-96 datatablefilter-popover',
                'default-width' => false,
                'default-colors' => true,
                'default-styling' => true,
                'x-transition:enter' => 'transition ease-out duration-100',
            ]
        );

        $this->setSortingPillsStatus(false);
        $this->hideBulkActionsWhenEmpty(false);
       // $this->showBulkActionsSections(true);

    }

    public function columns(): array
    {
        return [
            Column::make('Date', 'created_at')
                ->sortable()
                ->format(function ($value) {
                    return $value ? UsDateFormat($value) : '-';
                })
                ->html(),

            Column::make("No", "doc_number")
                ->searchable()
                ->sortable(),

            Column::make('Customer', 'bill_email')
                ->sortable()
                ->format(function ($value, $row) {
                   return $row->bill_email == null ? '-' : $row->bill_email;
                })
                ->html(),

            Column::make("Amount", "TotalAmt")
                ->format(function ($value) {

                    return $value ? formatCurrency($value) : '-';
                })
                ->sortable()
                ->searchable()
                ->html(),

            Column::make(" Status", "due_date")
                ->sortable()
                ->format(function ($value,$row) {
                    if ($row->email_status=="Unpaid" || $row->email_status=="Sent") {
                        $due_date = Carbon::parse($row->due_date);
                        $current_date = Carbon::now();

                        if ($due_date->isToday()) {
                            return "Due today";
                        }

                        if ($due_date->greaterThan($current_date)) {
                            return "<span class='text-green-500'>Due in ".$due_date->diffForHumans($current_date, true)."</span>";
//                            return ucfirst('due in '.$due_date->diffForHumans($current_date, true));
                        }

                        return  "<span class='text-red-500'>Overdue by ".$due_date->diffForHumans($current_date, true)."</span>";

                    }else{
                        return getSVStatusBadge($value);
                    }

                })
                ->html(),

            Column::make("Offered Payment Options", "payment_offer")
                ->sortable()
                ->format(function ($value) {
                   return ($value)?$value : '-';
                })
                ->html(),

            Column::make("Net Term Offered", "financing_terms")
                ->sortable()
                ->format(function ($value) {
                    if (!$value) {
                        return '-';
                    }
                    $terms = json_decode($value, true);
                    $displayTerms = [];

                    if ($terms['is_check_30_days'] ?? false) {
                        $displayTerms[] = '30 Days';
                    }
                    if ($terms['is_check_60_days'] ?? false) {
                        $displayTerms[] = '60 Days';
                    }
                    if ($terms['is_check_90_days'] ?? false) {
                        $displayTerms[] = '90 Days';
                    }

                     return implode(', ', $displayTerms);
                })
                ->html(),

            Column::make(" Terms Fee covered by Merchant", "financing_fees")
                ->sortable()
                ->format(function ($value) {
                    if ($value !== null) {
                        return '<span class="rounded-full p-2 selected-duration">' . $value . '</span>';
                    } else {
                        return '-';

                    }
                })
                ->html(),
            Column::make("  Processing Fee covered by", "direct_pay")
                ->sortable()
                ->format(function ($value) {
                    return getSVStatusBadge(ucfirst($value));
                })
                ->html(),

          Column::make("Action")
                ->label(
                    function ($row, Column $column) {
                      return view('livewire.merchant.draft-invoices.actions.actions', ['invoice' => $row])->render();
                    })
                ->html(),



//
//            Column::make("Action")
//                ->label(
//                    function ($row, Column $column) {
//                        $html = '';
//                        if ($row->status == 'pending') {
//                            $html = '<a class="d-flex justify-content-start align-items-center"
//                                    wire:click="cancelInvoice(' . $row->id . ')"
//                                    href="javascript:void(0)">
//                                    <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
//                                        fill="none" xmlns="http://www.w3.org/2000/svg">
//                                        <path
//                                            d="M13.3333 5.0013V4.33464C13.3333 3.40121 13.3333 2.9345 13.1517 2.57798C12.9919 2.26438 12.7369 2.00941 12.4233 1.84962C12.0668 1.66797 11.6001 1.66797 10.6667 1.66797H9.33333C8.39991 1.66797 7.9332 1.66797 7.57668 1.84962C7.26308 2.00941 7.00811 2.26438 6.84832 2.57798C6.66667 2.9345 6.66667 3.40121 6.66667 4.33464V5.0013M8.33333 9.58464V13.7513M11.6667 9.58464V13.7513M2.5 5.0013H17.5M15.8333 5.0013V14.3346C15.8333 15.7348 15.8333 16.4348 15.5608 16.9696C15.3212 17.44 14.9387 17.8225 14.4683 18.0622C13.9335 18.3346 13.2335 18.3346 11.8333 18.3346H8.16667C6.76654 18.3346 6.06647 18.3346 5.53169 18.0622C5.06129 17.8225 4.67883 17.44 4.43915 16.9696C4.16667 16.4348 4.16667 15.7348 4.16667 14.3346V5.0013"
//                                            stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
//                                            stroke-linejoin="round" />
//                                    </svg>
//                                </a>';
//                        }
//                        return $html;
//                    })
//                ->html(),
        ];
    }

    public function filters(): array
    {
        $user = loggedInUser();
        $company = $user->company();

        $statusArray = array(
            'pending' => 'Pending',
            'accepted' => 'Accepted',
            'rejected' => 'Rejected',
            'cancel' => 'Cancel',
        );
        $statusArray = array_combine($statusArray, $statusArray); // Make keys and values identical
        $statusArray = ['' => 'All'] + $statusArray; // Add 'All' at the top
        return [
            TextFilter::make('Customer')
                ->config([
                    'placeholder' => 'Search customer',
                    'maxlength' => '200',
                ])
                ->filter(function (Builder $builder, string $value){
                        $builder->where("bill_email",'like', '%' . $value . '%');
                }),

            MultiSelectFilter::make('Payment Options', 'payment_offer')
                ->options(
                    [
                        'net-terms' => 'net-terms',
                        'direct-payment' => 'direct payment',
                        'both' => 'both'
                    ]
                )
                ->setPillsSeparator('<br />')
                ->filter(function (Builder $builder, array $value) use ($company) {
                    $builder->where(function ($q) use ($value) {
                        if (in_array('net-terms', $value, true)) {
                            $q->orwhere('payment_offer', 'net-terms');
                        }
                        if (in_array('direct-payment', $value, true)) {
                            $q->orwhere('payment_offer', 'direct-payment');
                        }
                        if (in_array('both', $value, true)) {
                            $q->orwhere('payment_offer', 'both');
                        }
                    })->where('merchant_company_id', $company->id);
                }),
            MultiSelectFilter::make('Net Terms')
                ->options(
                    [
                        '30' => '30 Days',
                        '60' => '60 Days',
                        '90' => '90 Days',
                    ]
                )
                ->setPillsSeparator('<br />')
                ->filter(function (Builder $builder, array $value) use ($company) {
                    $builder->where(function ($q) use ($value) {
                        if (in_array('30', $value, true)) {
                            $q->orWhereRaw(
                                "JSON_EXTRACT(financing_terms, '$.is_check_30_days') = ?",
                                [true]
                            );
                        }
                        if (in_array('60', $value, true)) {
                            $q->orWhereRaw(
                                "JSON_EXTRACT(financing_terms, '$.is_check_60_days') = ?",
                                [true]
                            );
                        }
                        if (in_array('90', $value, true)) {
                            $q->orWhereRaw(
                                "JSON_EXTRACT(financing_terms, '$.is_check_90_days') = ?",
                                [true]
                            );
                        }
                    })->where('merchant_company_id', $company->id);
                }),

            MultiSelectFilter::make('Fee Covered by Seller')
                ->options(
                    [
                        '30' => '30 Days',
                        '60' => '60 Days',
                        '90' => '90 Days',
                    ]
                )
                ->setPillsSeparator('<br />')
                ->filter(function (Builder $builder, array $value) use ($company) {
                    $builder->where(function ($q) use ($value) {
                        if (in_array('30', $value, true)) {
                            $q->orwhere('financing_fees', 30);
                        }
                        if (in_array('60', $value, true)) {
                            $q->orwhere('financing_fees', 60);
                        }
                        if (in_array('90', $value, true)) {
                            $q->orwhere('financing_fees', 90);
                        }
                    })->where('merchant_company_id', $company->id);
                }),
            MultiSelectFilter::make('Fee Covered for Direct Payment')
                ->options(
                    [
                        'merchant' => 'Merchant',
                        'customer' => 'Customer',
                    ]
                )
                ->setPillsSeparator('<br />')
                ->filter(function (Builder $builder, array $value) use ($company) {
                    $builder->where(function ($q) use ($value) {
                        if (in_array('merchant', $value, true)) {
                            $q->orwhere('direct_pay', 'merchant');
                        }
                        if (in_array('customer', $value, true)) {
                            $q->orwhere('direct_pay', 'customer');
                        }

                    })->where('merchant_company_id', $company->id);
                }),

            DateRangeFilter::make('Date', 'created_at')
                ->config([
                    'allowInput' => true,   // Allow manual input of dates
                    'altFormat' => 'F j, Y', // Date format that will be displayed once selected
                    'ariaDateFormat' => 'F j, Y', // An aria-friendly date format
                    'dateFormat' => 'Y-m-d', // Date format that will be received by the filter
                    'placeholder' => 'Enter Date Range', // A placeholder value
                    'locale' => 'en',
                ])
                ->setFilterPillValues([0 => 'minDate', 1 => 'maxDate']) // The values that will be displayed for the Min/Max Date Values
                ->filter(function (Builder $builder, array $dateRange) { // Expects an array.
                    $builder
                        ->whereDate('created_at', '>=', $dateRange['minDate']) // minDate is the start date selected
                        ->whereDate('created_at', '<=', $dateRange['maxDate']); // maxDate is the end date selected
                })
        ];
    }

    public function editSelected()
    {
        $selected = $this->getSelected();
        $selected = implode(',', $selected);
        $this->dispatch('setSelectedInvoicesdraft', ['selected' => $selected]);
    }


    public function cancelInvoice($id)
    {
        try {
            $id = $id;
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "cancel";
                $pendingInvoice->save();
                $this->dispatch('alert_pop', 'success', 'Invoice canceled successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
        }
    }

    public function builder(): Builder
    {
        $this->resetPage();
        $user = loggedInUser();
        $company = $user->company();
        $query = QuickbookInvoice::query()
            ->where('merchant_company_id', $company->id)
            ->where(function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('email_status', 'Draft')->orwhere('email_status', 'Sent');
                })->where('invoice_status', 'Unpaid')->whereNull('harvv_invoice_id');

            })
            ->where(function ($query) {
                $query->where('bill_email', '!=', '')
                    ->orWhere('customer_ref', '!=', '');
            })->select('quickbook_invoices.*');

        return $query;
    }

    #[On('merchant_draft_invoice_save_filters')]
    public function merchant_draft_invoice_save_filters($url)
    {
        $user = loggedInUser();
        $company = $user->company();

        if (parse_url($url, PHP_URL_QUERY)) {
            $new = new SaveFilters();
            $new->name = 'Filter ' . date('Y-m-d H:i:s');
            $new->type = 'merchant_draft_invoice_save_filters';
            $new->company_id = $company->id;
            $new->data = $url;
            $new->save();
            notify('Filters saved successfully', 'success');
            return redirect()->to($url);
        } else {
            $this->dispatch('alert_pop', 'error', 'No filters to save');
        }

    }

    private function hideBulkActionsWhenEmpty(bool $false)
    {

    }
}
