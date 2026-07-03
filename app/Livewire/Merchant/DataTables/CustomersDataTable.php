<?php

namespace App\Livewire\Merchant\DataTables;

use App\Models\Invoice;
use App\Models\MerchantCustomer;
use App\Models\SaveFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\User;
use Rappasoft\LaravelLivewireTables\Views\Filters\TextFilter;
use function Laravel\Prompts\select;

class CustomersDataTable extends DataTableComponent
{
    protected $model = MerchantCustomer::class;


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
        $this->setPrimaryKey('customer_user_id');
        $this->useComputedPropertiesDisabled();
        $this->setOfflineIndicatorStatus(false);
        $this->setOfflineIndicatorEnabled();
        $this->setSearchEnabled();
       // $this->setSearchVisibilityEnabled();
        $this->setPerPageVisibilityEnabled();
        $this->setPerPageAccepted([10, 25, 50, 100]);
        $this->setDefaultSort('created_at', 'desc');

        $this->setSortingPillsStatus(false);
        $this->setBulkActionsStatus(false);
    }

    public function columns(): array
    {
        return [
//            Column::make("Id", "id")
//                ->sortable(),

            Column::make('Id', 'customer.id')
                ->sortable()
                ->searchable()
                ->format(function($value) {
                    return $value??'-';
                })
                ->html(),

            // Display full_name instead of customer.full_name
            Column::make('Customer', 'customer.first_name')
                ->sortable()
                ->format(function($value, $row) {
                    return $row->customer->first_name . ' ' . $row->customer->last_name . ' (' . @$row->customer_company->company_name . ')';
                })
                ->html(),

            Column::make('Email', 'customer.email')
                ->sortable()
                ->format(function($value, $row) {
                    return $row->customer->email;
                })
                ->html(),

             Column::make('Phone', 'customer.phone_number')
                            ->sortable()
                            ->format(function($value, $row) {
                                return $row->customer->phone_number??'-';
                            })
                            ->html(),



            Column::make('Created At', 'created_at')
                ->sortable()
                ->format(function($value) {
                    return $value ? date('M d, Y', strtotime($value)) : '-';
                })
                ->html(),

            Column::make('Updated At', 'updated_at')
                ->sortable()
                ->format(function($value) {
                    return $value ? date('M d, Y', strtotime($value)) : '-';
                })
                ->html()
        ];
    }

    public function headerSearch(): bool
    {
        return false;
    }

    public function footerSearch(): bool
    {
        return true;
    }

    public function builder(): Builder
    {
        $this->resetPage();
        $user = loggedInUser();
        $company = $user->company();
        $query = MerchantCustomer::query()
            ->where('company_id', $company->id)
            ->whereHas('customer') // Add the condition to filter only those with a related customer
            ->with(['customer', 'customer_company'])
            ->select(['merchant_customers.id', 'merchant_customers.*']);

        return $query;
    }


    public function filters(): array
    {
        $user = loggedInUser();
        $company = $user->company();

        return [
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
            TextFilter::make('Email')
                ->config([
                    'placeholder' => 'Search email',
                    'maxlength' => '200',
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->whereHas('customer', function($q) use ($value) {
                        $q->where(function($subQ) use ($value) {
                            $subQ->whereRaw("email like ?", ['%' . $value . '%']);
                        });
                    });
                }),

            TextFilter::make('Phone')
                ->config([
                    'placeholder' => 'Search phone',
                    'maxlength' => '200',
                ])
                ->filter(function(Builder $builder, string $value) {
                    $builder->whereHas('customer', function($q) use ($value) {
                        $q->where(function($subQ) use ($value) {
                            $subQ->whereRaw("phone_number like ?", ['%' . $value . '%']);
                        });
                    });
                }),

            ];
    }


    #[On('merchant_customers_save_filters')]
    public function merchant_customers_save_filters($url)
    {
        if (parse_url($url, PHP_URL_QUERY)) {
            $new = new SaveFilters();
            $new->name = 'Filter ' . date('Y-m-d H:i:s');
            $new->type = 'merchant_customers';
            $new->data = $url;
            $new->save();
            notify('Filters saved successfully', 'success');
            return redirect()->to($url);
//            $this->dispatch('alert_pop', 'success', 'Filters saved successfully');
        }else{
            $this->dispatch('alert_pop', 'error', 'No filters to save');
        }

    }
}
