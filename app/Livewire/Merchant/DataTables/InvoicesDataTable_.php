<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class InvoicesDataTable_ extends DataTableComponent
{
    protected $model = Invoice::class;

    public string $tableName = 'invoices-table';

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setDefaultSort('created_at', 'desc')
            ->setSearchEnabled()
            ->setSearchVisibilityEnabled()
            ->setPerPageVisibilityEnabled()
            ->setPerPageAccepted([10, 25, 50, 100])
            ->setPerPage(10);
    }

    public function getTableAttributes(): array
    {
        return [
            'class' => 'table table-bordered table-striped',
        ];
    }

    public function getTableRowUrl($row): string
    {
        return '#';
    }

    public function getTableRowUrlTarget($row): string
    {
        return '_self';
    }

    public function setTableRowAttributes($row): array
    {
        return [];
    }

    public function setTableDataAttributes($row, Column $column): array
    {
        return [];
    }

    public function reorder($items): void
    {
        // Handle reordering if needed
    }

    public function filters(): array
    {
        return [
            TextFilter::make('Harvv ID')
                ->config([
                    'placeholder' => 'Search Harvv ID',
                    'maxlength' => '50'
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('harvv_linked_id', 'like', '%'.$value.'%');
                }),
            TextFilter::make('Customer')
                ->config([
                    'placeholder' => 'Search Customer Name',
                    'maxlength' => '50'
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->whereHas('customer', function($query) use ($value) {
                        $query->where('first_name', 'like', '%'.$value.'%')
                              ->orWhere('last_name', 'like', '%'.$value.'%');
                    });
                }),
            SelectFilter::make('Status')
                ->options([
                    '' => 'All',
                    'pending' => 'Pending',
                    'paid' => 'Paid',
                    'overdue' => 'Overdue',
                    'cancelled' => 'Cancelled'
                ])
                ->filter(function(Builder $builder, string $value) {
                    if ($value) {
                        $builder->where('merchant_status', $value);
                    }
                }),
            TextFilter::make('Amount')
                ->config([
                    'placeholder' => 'Search Amount',
                    'maxlength' => '20'
                ])
                ->filter(function(Builder $builder, string $value) {
                    $cleanValue = str_replace(['$', ','], '', $value);
                    $builder->where('total_amount', 'like', '%'.$cleanValue.'%');
                }),
            TextFilter::make('Due Date')
                ->config([
                    'placeholder' => 'Search Due Date (YYYY-MM-DD)',
                    'maxlength' => '10'
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->where('due_date', 'like', '%'.$value.'%');
                }),
        ];
    }

    public $columnSearch = [
        'harvv_linked_id' => null,
        'customer_name' => null,
        'total_amount' => null,
        'merchant_status' => null,
        'due_date' => null,
    ];

    public function columns(): array
    {
        return [
//            Column::make('Harvv ID', 'harvv_linked_id')
//                ->sortable()
//                ->searchable(),

//            Column::make('Invoice Number', 'invoice_number')
//                ->sortable()
//                ->searchable(),


            Column::make('Harvv ID', 'harvv_linked_id')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('merchant.invoices.input-search', ['field' => 'harvv_linked_id', 'columnSearch' => $this->columnSearch]);
                })
                ->html(),

            Column::make('Customer', 'customer.first_name')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('livewire.merchant.invoices.includes.input-search', ['field' => 'customer_name', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value, $row) {
                    return $row->customer->first_name . ' ' . $row->customer->last_name . ' (' . @$row->customer_company->company_name . ')';
                })
                ->html(),

            Column::make('Amount', 'total_amount')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('livewire.merchant.invoices.includes.input-search', ['field' => 'total_amount', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return '$' . number_format($value, 2);
                })
                ->html(),

            Column::make('Status', 'merchant_status')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('livewire.merchant.invoices.includes.input-search', ['field' => 'merchant_status', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return ucfirst($value);
                })
                ->html(),

            Column::make('Due Date', 'due_date')
                ->sortable()
                ->secondaryHeader(function() {
                    return view('livewire.merchant.invoices.includes.input-search', ['field' => 'due_date', 'columnSearch' => $this->columnSearch]);
                })
                ->format(function($value) {
                    return $value ? date('M d, Y', strtotime($value)) : '-';
                })
                ->html(),

            Column::make('Created At', 'created_at')
                ->sortable()
                ->format(function($value) {
                    return date('M d, Y H:i', strtotime($value));
                }) ->html(),

            Column::make('Actions')
                ->label(function($row, Column $column) {
                    if (!$row) return '';
                    return view('livewire.merchant.invoices.table-actions', compact('row'));
                })
                ->html(),
        ];
    }

    public function headerSearch(): bool
    {
        return true;
    }

    public function footerSearch(): bool
    {
        return true;
    }

    public function builder(): Builder
    {
        $user = loggedInUser();
        $company = $user->company();
        $query = Invoice::query()
//            ->where('merchant_company_id', $company->id)
            ->with(['customer', 'customer_company'])
            ->select(['invoices.id', 'invoices.*']);

        // Apply column searches
        // Apply column searches with improved handling
        if ($this->columnSearch['harvv_linked_id']) {
            $query->where('harvv_linked_id', 'like', '%' . trim($this->columnSearch['harvv_linked_id']) . '%');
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

        return $query;
    }
}
