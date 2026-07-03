<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Columns\BooleanColumn;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Columns\ImageColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\LinkColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\MultiSelectFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;

class InvoicesDataTable extends DataTableComponent
{
    protected $model = Invoice::class;

    public string $tableName = 'invoices-table';


    public $columnSearch = [
        'harvv_linked_id' => null,
        'customer_name' => null,
        'total_amount' => null,
        'merchant_status' => null,
        'due_date' => null,
    ];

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

    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'harvv_linked_id')
                ->sortable()
                ->searchable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'harvv_linked_id', 'columnSearch' => $this->columnSearch]);
                })->html(),

            Column::make('Customer', 'customer.first_name')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'customer_name', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value, $row) {
                    return $row->customer->first_name . ' ' . $row->customer->last_name . ' (' . @$row->customer_company->company_name . ')';
                })
                ->html(),

            Column::make('Amount', 'total_amount')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'total_amount', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return '$' . number_format($value, 2);
                })
                ->html(),

            Column::make('Status', 'merchant_status')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'merchant_status', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return ucfirst($value);
                })
                ->html(),
            Column::make('Due Date', 'due_date')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'due_date', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return $value ? date('M d, Y', strtotime($value)) : '-';
                })
                ->html(),
//            Column::make('E-mail', 'email')
//                ->sortable()
//                ->searchable(),
//            Column::make('Address', 'address.address')
//                ->sortable()
//                ->searchable()
//                ->collapseOnTablet(),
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
        if ($this->columnSearch['harvv_linked_id'] && !empty(trim($this->columnSearch['harvv_linked_id']))) {
            $query->where('harvv_linked_id', '=', trim($this->columnSearch['harvv_linked_id']));
        }

        if ($this->columnSearch['customer_name']) {
            $searchTerm = trim($this->columnSearch['customer_name']);
            $query->whereHas('customer', function($q) use ($searchTerm) {
                $q->where(function($subQ) use ($searchTerm) {
                    $subQ->whereRaw("CONCAT(first_name, ' ', last_name) like ?", ['%' . $searchTerm . '%'])
                        ->orWhereRaw("CONCAT(last_name, ' ', first_name) like ?", ['%' . $searchTerm . '%']);
                });
            });
        }

        if ($this->columnSearch['total_amount']) {
            $cleanAmount = str_replace(['$', ','], '', trim($this->columnSearch['total_amount']));
            if (is_numeric($cleanAmount)) {
                $query->where('total_amount', '=', $cleanAmount);
            }
        }

        if ($this->columnSearch['merchant_status']) {
            $query->where('merchant_status', '=', trim($this->columnSearch['merchant_status']));
        }

        if ($this->columnSearch['due_date']) {
            $searchDate = trim($this->columnSearch['due_date']);
            try {
                $date = date('Y-m-d', strtotime($searchDate));
                $query->whereDate('due_date', '=', $date);
            } catch (\Exception $e) {
                // Invalid date format, skip the filter
            }
        }

        return $query->latest();
    }

    public function headerSearch(): bool
    {
        return true;
    }

    public function footerSearch(): bool
    {
        return true;
    }

    public function filters(): array
    {
        return [
            TextFilter::make('Name')
                ->config([
                    'placeholder' => 'Search Name',
                    'maxlength' => '25',
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('harvv_linked_id', 'like', '%'.$value.'%');
                }),
        ];
    }

}
