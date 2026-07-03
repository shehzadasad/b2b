<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\Invoice;
use App\Models\SaveFilters;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Columns\BooleanColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\ImageColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\LinkColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateRangeFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\NumberFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\NumberRangeFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;
use Rappasoft\LaravelLivewireTables\Views\Column;

class InvoicesDataTable extends DataTableComponent
{
    protected $model = Invoice::class;

    public string $tableName = 'invoices_table';
    public $invoices_table = 'invoices_table';


    public array $columnSearch = [
        'harvv_linked_id' => null,
        'customer_name' => null,
        'total_amount' => null,
        'merchant_status' => null,
        'due_date' => null,
    ];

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

    public function clearColumnSearch($field): void
    {
        $this->columnSearch[$field] = null;
        $this->resetPage();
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
        $this->setBulkActionsStatus(true);


    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'harvv_linked_id')
                ->sortable()
                ->searchable(),

            Column::make('Customer', 'customer.first_name')
                ->sortable()
                ->format(function($value, $row) {
                    return $row->customer->first_name . ' ' . $row->customer->last_name . ' (' . @$row->customer_company->company_name . ')';
                })
                ->html(),

            Column::make('Invoice Amount', 'total_amount')
                ->sortable()
                ->format(function($value) {
                    return '$' . number_format($value, 2);
                })
                ->html(),

             Column::make('Invoice Date', 'created_at')
                ->sortable()
                ->format(function($value) {
                    return $value ? UsDateFormat($value) : '-';
                })
                ->html(),

            Column::make('Due Date', 'due_date')
                ->sortable()
                ->format(function($value) {
                    return $value ? UsDateFormat($value) : '-';
                })
                ->html(),



            Column::make('Status', 'merchant_status')
                ->sortable()
                ->format(function($value) {
                    return view('livewire.common.status-popup.invoice_status', ['value' => $value]);

                })
                ->html(),

            Column::make('Payment Status')
                ->label(
                    function($row, Column $column){
                       if ($row->oatfi_invoice_loan) {
                           return $row->oatfi_invoice_loan->merchant_status ?? 'N/A';
                       }else{
                           if ($row->customerRepayment) {
                               return $row->customerRepayment->status ?? 'N/A';
                           }else{
                               return 'N/A';
                           }
                       }
                    })
                ->html(),
            Column::make('Net Terms Applied')
                ->label(
                    function($row, Column $column){
                       if ($row->oatfi_invoice_loan) {
                           return 'Yes';
                       }else{
                           if ($row->oatfi_invoice_terms_conditions_last) {
                               return 'Yes';
                           }else{
                               return 'No';
                           }
                       }
                    })
                ->html(),
            Column::make('Payment Method')
                ->label(
                    function($row, Column $column){
                           if ($row->customerRepayment) {
                              if ($row->customerRepayment->trans_json!=null){
                                    $trans_json = json_decode($row->customerRepayment->trans_json);
                                    if (isset($trans_json->method_type)) {
                                        return !empty($trans_json->method_type)?$trans_json->method_type : 'N/A';
                                    }else{
                                        return 'N/A';
                                    }
                              }else{
                                    return 'N/A';
                              }
                           }else{
                               return 'N/A';
                           }
                       })
                ->html(),

        Column::make('Last Updated', 'updated_at')
                ->sortable()
                ->format(function($value) {
                    return $value ? date('M d, Y', strtotime($value)) : '-';
                })
                ->html(),

            Column::make('Payment Link')
                ->label(
                    function ($row, Column $column) {
                        if ($row->uuid != '') {
                            return view('livewire.customer.invoices.invoice-actions.payment_link', ['row' => $row]);
                        } else {
                            return 'N/A';
                        }
                    })
                ->html(),




            Column::make('Actions')
                ->label(
                    function($row, Column $column){
                        return "<a href='".route('invoices.detail', ['id' => encrypt($row->id)])."' class='btn btn-sm btn-primary'>View</a>";
                    })
                ->html()
        ];
    }

    public function builder(): Builder
    {
        $this->resetPage();
        $user = loggedInUser();
        $company = $user->company();
        $query = Invoice::query()
            ->where('merchant_company_id', $company->id)
            ->with(['customer', 'customer_company'])
            ->select(['invoices.id', 'invoices.*']);

        // Apply column searches
        // Apply column searches with improved handling
//        if ($this->columnSearch['harvv_linked_id'] && !empty(trim($this->columnSearch['harvv_linked_id']))) {
//            $query->where('harvv_linked_id', '=', trim($this->columnSearch['harvv_linked_id']));
//        }
//
//        if ($this->columnSearch['customer_name']) {
//            $searchTerm = trim($this->columnSearch['customer_name']);
//            $query->whereHas('customer', function($q) use ($searchTerm) {
//                $q->where(function($subQ) use ($searchTerm) {
//                    $subQ->whereRaw("CONCAT(first_name, ' ', last_name) like ?", ['%' . $searchTerm . '%'])
//                        ->orWhereRaw("CONCAT(last_name, ' ', first_name) like ?", ['%' . $searchTerm . '%']);
//                });
//            });
//        }
//
//        if ($this->columnSearch['total_amount']) {
//            $cleanAmount = str_replace(['$', ','], '', trim($this->columnSearch['total_amount']));
//            if (is_numeric($cleanAmount)) {
//                $query->where('total_amount', '=', $cleanAmount);
//            }
//        }
//
//        if ($this->columnSearch['merchant_status']) {
//            $query->where('merchant_status', '=', trim($this->columnSearch['merchant_status']));
//        }
//
//        if ($this->columnSearch['due_date']) {
//            $searchDate = trim($this->columnSearch['due_date']);
//            try {
//                $date = date('Y-m-d', strtotime($searchDate));
//                $query->whereDate('due_date', '=', $date);
//            } catch (\Exception $e) {
//                // Invalid date format, skip the filter
//            }
//        }

        return $query;
    }

    public function headerSearch(): bool
    {
        return false;
    }

    public function footerSearch(): bool
    {
        return true;
    }

    public function filters(): array
    {
        $user = loggedInUser();
        $company = $user->company();

        $statusArray = Invoice::MERCHANT_STATUS;
        $statusArray = array_combine($statusArray, $statusArray); // Make keys and values identical
        $statusArray = ['' => 'All'] + $statusArray; // Add 'All' at the top
        return [
            TextFilter::make('ID')
                ->config([
                    'placeholder' => 'Search by ID',
                    'maxlength' => '25',
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('harvv_linked_id', 'like', '%'.$value.'%');
                }),
            TextFilter::make('Customer')
                ->config([
                    'placeholder' => 'Search customer',
                    'maxlength' => '200',
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->whereHas('customer', function($q) use ($value) {
                        $q->where(function($subQ) use ($value) {
                            $subQ->whereRaw("CONCAT(first_name, ' ', last_name) like ?", ['%' . $value . '%'])
                                ->orWhereRaw("CONCAT(last_name, ' ', first_name) like ?", ['%' . $value . '%']);
                        });
                    });
                }),

            NumberFilter::make('Amount')
                ->config([
                    'min' => 0, // Minimum Value Accepted
                    'max' => 9999999, // Maximum Value Accepted
                    'placeholder' => 'Enter Amount', // A placeholder value
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('total_amount', 'like', "%".$value);
                }),


            DateRangeFilter::make('Due Date', 'due_date')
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
                        ->whereDate('invoices.due_date', '>=', $dateRange['minDate']) // minDate is the start date selected
                        ->whereDate('invoices.due_date', '<=', $dateRange['maxDate']); // maxDate is the end date selected
                }),


            SelectFilter::make('Status')
                ->options($statusArray)
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('merchant_status', $value);
                }),

            SelectFilter::make('Net Terms Applied')
                ->options(['' => 'All', 'Yes' => 'Yes', 'No' => 'No'])
                ->filter(function(Builder $builder, string $value) use ($company){
                    if ($value === 'Yes') {
                        $builder->where(function ($bul){
                            $bul->has('oatfi_invoice_loan')
                                ->orWhereHas('oatfi_invoice_terms_conditions_last');

                        })
                        ->where('merchant_company_id', $company->id);
                    } elseif ($value === 'No') {
                        $builder->doesntHave('oatfi_invoice_terms_conditions_last');
                    }
                }),
            SelectFilter::make('Payment Method')
                ->options(['' => 'All', 'CARD' => 'CARD', 'BANK' => 'BANK'])
                ->filter(function (Builder $builder, string $value) use ($company) {
                    if (in_array($value, ['CARD', 'BANK'], true)) {
                        $builder->where('merchant_company_id', $company->id)
                            ->whereHas('customerRepayment', function ($query) use ($value) {
                                $query->where('trans_json->method_type', $value); // JSON condition
                            });
                    }
                })
        ];
    }

    #[On('merchant_invoice_save_filters')]
    public function merchantInvoiceSaveFilters($url)
    {
        $user = loggedInUser();
        $company = $user->company();
        if (parse_url($url, PHP_URL_QUERY)) {
            $new = new SaveFilters();
            $new->name = 'Filter ' . date('Y-m-d H:i:s');
            $new->type = 'merchant_invoice';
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
