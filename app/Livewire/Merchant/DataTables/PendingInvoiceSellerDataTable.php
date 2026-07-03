<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\MerchantCustomer;
use App\Models\SaveFilters;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\PendingInvoice;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateRangeFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectDropdownFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;

class PendingInvoiceSellerDataTable extends DataTableComponent
{
    protected $model = PendingInvoice::class;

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
        $this->setPrimaryKey('id');
        $this->useComputedPropertiesDisabled();
        $this->setOfflineIndicatorStatus(false);
        $this->setOfflineIndicatorEnabled();
        $this->setSearchEnabled();
        $this->setSearchVisibilityEnabled();
        $this->setPerPageVisibilityEnabled();
        $this->setPerPageAccepted([10, 25, 50, 100]);
        $this->setDefaultSort('created_at', 'desc');
        $this->setSortingPillsStatus(false);
        $this->setBulkActionsStatus(false);
        $this->setFilterPopoverAttributes(
            [
                'class' => 'w-96 datatablefilter-popover',
                'default-width' => false,
                'default-colors' => true,
                'default-styling' => true,
                'x-transition:enter' => 'transition ease-out duration-100',
            ]
        );
    }

    public function columns(): array
    {
        return [
            Column::make("ID", "harvv_linked_id")
                ->sortable(),

            Column::make('Bill To', 'customer.first_name')
                ->sortable()
                ->format(function ($value, $row) {

                    if (isset($row->customer->first_name)) {
                        return $row->customer->first_name . ' ' . $row->customer->last_name . ' (' . @$row->customer_company->company_name . ')';
                    } else {
                        return $row->customer_email;

                    }
                })
                ->html(),

            Column::make("Issue Date", "created_at")
                ->sortable()
                ->format(function ($value) {
                    return $value ? UsDateFormat($value) : '-';
                })
                ->html(),

            Column::make("Due Date", "json_data")
                ->format(function ($value) {
                    $data = json_decode($value);
                    return $data->due_date ? UsDateFormat($data->due_date) : '-';
                })
                ->sortable()
                ->html(),
            Column::make("Total", "json_data")
                ->format(function ($value) {
                    $data = json_decode($value);
                    return $data->total ? formatCurrency($data->total) : '-';
                })
                ->sortable()
                ->html(),
            Column::make("Status", "status")
                ->sortable()
                ->format(function ($value) {
                    return getSVStatusBadge($value);
                })
                ->html(),

            Column::make("Action")
                ->label(
                    function ($row, Column $column) {
                        $html = '<div class="btn-group">';
                        if ($row->status == 'pending') {
                            $html .= '<a class="btn btn-sm btn-default"
                                    wire:click="cancelInvoice(' . $row->id . ')"
                                    href="javascript:void(0)">
                                    <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path
                                            d="M13.3333 5.0013V4.33464C13.3333 3.40121 13.3333 2.9345 13.1517 2.57798C12.9919 2.26438 12.7369 2.00941 12.4233 1.84962C12.0668 1.66797 11.6001 1.66797 10.6667 1.66797H9.33333C8.39991 1.66797 7.9332 1.66797 7.57668 1.84962C7.26308 2.00941 7.00811 2.26438 6.84832 2.57798C6.66667 2.9345 6.66667 3.40121 6.66667 4.33464V5.0013M8.33333 9.58464V13.7513M11.6667 9.58464V13.7513M2.5 5.0013H17.5M15.8333 5.0013V14.3346C15.8333 15.7348 15.8333 16.4348 15.5608 16.9696C15.3212 17.44 14.9387 17.8225 14.4683 18.0622C13.9335 18.3346 13.2335 18.3346 11.8333 18.3346H8.16667C6.76654 18.3346 6.06647 18.3346 5.53169 18.0622C5.06129 17.8225 4.67883 17.44 4.43915 16.9696C4.16667 16.4348 4.16667 15.7348 4.16667 14.3346V5.0013"
                                            stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </a>';

                            $html .= '  <a class="btn btn-sm btn-primary"  wire:click="viewDetail(' . $row->id . ')"
                                            href="javascript:void(0)">
                                            <i class="fa fa-eye"></i>
                                            <span>View</span>
                                        </a>';
                        }
                        $html .= "</div>";
                        return $html;
                    })
                ->html(),
        ];
    }

    function viewDetail($id)
    {
        return redirect(route('merchant.customers.pending.invoices.detail', encrypt($id)));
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
            TextFilter::make('ID')
                ->config([
                    'placeholder' => 'Search by ID',
                    'maxlength' => '25',
                ])
                ->filter(function (Builder $builder, string $value) {
                    $builder->where('harvv_linked_id', 'like', '%' . $value . '%');
                }),
            TextFilter::make('Customer')
                ->config([
                    'placeholder' => 'Search customer',
                    'maxlength' => '200',
                ])
                ->filter(function (Builder $builder, string $value) use ($company) {
                    $builder->whereHas('customer', function ($q) use ($value, $company) {
                        $q->where(function ($subQ) use ($value) {
                            $subQ->whereRaw("CONCAT(first_name, ' ', last_name) like ?", ['%' . $value . '%'])
                                ->orWhereRaw("CONCAT(last_name, ' ', first_name) like ?", ['%' . $value . '%']);
                        })->where('merchant_company_id', $company->id)->where('sent_by', 'customer');
                    });
                }),

            MultiSelectFilter::make('Payment Options', 'type')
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
                            $q->orwhere('pending_invoices.type', 'net-terms');
                        }
                        if (in_array('direct-payment', $value, true)) {
                            $q->orwhere('pending_invoices.type', 'direct-payment');
                        }
                        if (in_array('both', $value, true)) {
                            $q->orwhere('pending_invoices.type', 'both');
                        }
                    })->where('merchant_company_id', $company->id)->where('sent_by', 'customer');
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
                            $q->orWhereRaw("json_contains(json_data->'$.durations', ?)", [
                                json_encode(["is_check_30_days" => true]),
                            ]);
                        }
                        if (in_array('60', $value, true)) {
                            $q->orWhereRaw("json_contains(json_data->'$.durations', ?)", [
                                json_encode(["is_check_60_days" => true]),
                            ]);
                        }
                        if (in_array('90', $value, true)) {
                            $q->orWhereRaw("json_contains(json_data->'$.durations', ?)", [
                                json_encode(["is_check_90_days" => true]),
                            ]);
                        }
                    })->where('merchant_company_id', $company->id)->where('sent_by', 'customer');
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
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [30]);
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['30']);
                        }
                        if (in_array('60', $value, true)) {
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [60]);
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['60']);
                        }
                        if (in_array('90', $value, true)) {
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [90]);
                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['90']);
                        }
                    })->where('merchant_company_id', $company->id)->where('sent_by', 'customer');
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
                            $q->orwhereRaw("json_extract(json_data, '$.direct_payment_fee_by') = ?", ['merchant']);
                        }
                        if (in_array('customer', $value, true)) {
                            $q->orwhereRaw("json_extract(json_data, '$.direct_payment_fee_by') = ?", ['customer']);
                        }

                    })->where('merchant_company_id', $company->id)
                        ->where('sent_by', 'customer');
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
                        ->whereDate('pending_invoices.created_at', '>=', $dateRange['minDate']) // minDate is the start date selected
                        ->whereDate('pending_invoices.created_at', '<=', $dateRange['maxDate']); // maxDate is the end date selected
                })




//            MultiSelectDropdownFilter::make('Fee Covered by Seller')
//                ->options(
//                    [
//                        '30'=>'30 Days',
//                        '60'=>'60 Days',
//                        '90'=>'90 Days',
//                    ]
//                )
//                ->setPillsSeparator('<br />')
//                ->filter(function (Builder $builder, array $value) use ($company) {
//                    $builder->where(function ($q) use ($value) {
//                        if (in_array('30', $value, true)) {
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [30]);
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['30']);
//                        }
//                        if (in_array('60', $value, true)) {
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [60]);
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['60']);
//                        }
//                        if (in_array('90', $value, true)) {
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [90]);
//                            $q->orwhereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", ['90']);
//                        }
//                    })->where('merchant_company_id', $company->id);
//                }),

//            NumberFilter::make('Amount')
//                ->config([
//                    'min' => 0, // Minimum Value Accepted
//                    'max' => 9999999, // Maximum Value Accepted
//                    'placeholder' => 'Enter Amount', // A placeholder value
//                ])
//                ->filter(function(Builder $builder, string $value) {
//                    $builder->where('total_amount', '<', $value);
//                }),
//
//
//            DateRangeFilter::make('Due Date', 'due_date')
//                ->config([
//                    'allowInput' => true,   // Allow manual input of dates
//                    'altFormat' => 'F j, Y', // Date format that will be displayed once selected
//                    'ariaDateFormat' => 'F j, Y', // An aria-friendly date format
//                    'dateFormat' => 'Y-m-d', // Date format that will be received by the filter
//                    'placeholder' => 'Enter Date Range', // A placeholder value
//                    'locale' => 'en',
//                ])
//                ->setFilterPillValues([0 => 'minDate', 1 => 'maxDate']) // The values that will be displayed for the Min/Max Date Values
//                ->filter(function (Builder $builder, array $dateRange) { // Expects an array.
//                    $builder
//                        ->whereDate('invoices.due_date', '>=', $dateRange['minDate']) // minDate is the start date selected
//                        ->whereDate('invoices.due_date', '<=', $dateRange['maxDate']); // maxDate is the end date selected
//                }),
//
//
//            SelectFilter::make('Status')
//                ->options($statusArray)
//                ->filter(function(Builder $builder, string $value) {
//                    $builder->where('merchant_status', $value);
//                }),
//
//            SelectFilter::make('Net Terms Applied')
//                ->options(['' => 'All', 'Yes' => 'Yes', 'No' => 'No'])
//                ->filter(function(Builder $builder, string $value) use ($company){
//                    if ($value === 'Yes') {
//                        $builder->where(function ($bul){
//                            $bul->has('oatfi_invoice_loan')
//                                ->orWhereHas('oatfi_invoice_terms_conditions_last');
//
//                        })
//                            ->where('merchant_company_id', $company->id);
//                    } elseif ($value === 'No') {
//                        $builder->doesntHave('oatfi_invoice_terms_conditions_last');
//                    }
//                }),
//            SelectFilter::make('Payment Method')
//                ->options(['' => 'All', 'CARD' => 'CARD', 'BANK' => 'BANK'])
//                ->filter(function (Builder $builder, string $value) use ($company) {
//                    if (in_array($value, ['CARD', 'BANK'], true)) {
//                        $builder->where('merchant_company_id', $company->id)
//                            ->whereHas('customerRepayment', function ($query) use ($value) {
//                                $query->where('trans_json->method_type', $value); // JSON condition
//                            });
//                    }
//                })
        ];
    }


    public function cancelInvoice($id)
    {
        try {
            $id = $id;
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "rejected";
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
        $query = PendingInvoice::query()
            ->where('merchant_company_id', $company->id)
            ->where('sent_by', 'customer')
            ->with(['customer', 'customer_company'])
            ->select(['pending_invoices.id', 'pending_invoices.*']);

        return $query;
    }

    #[On('merchant_pending_invoice_seller_save_filters')]
    public function merchant_pending_invoice_seller_save_filters($url)
    {
        $user = loggedInUser();
        $company = $user->company();
        if (parse_url($url, PHP_URL_QUERY)) {
            $array = $this->getTableStateToArray();
            $new = new SaveFilters();
            $new->name = 'Filter ' . date('Y-m-d H:i:s');
            $new->type = 'merchant_pending_invoice_seller_save_filters';
            $new->data = $url;
            $new->company_id = $company->id;
            $new->save();
            notify('Filters saved successfully', 'success');
            return redirect()->to($url);
        } else {
            $this->dispatch('alert_pop', 'error', 'No filters to save');
        }

    }
}
