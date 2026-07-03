<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\QBDatabaseModels\QuickbookCustomer;
use Illuminate\Http\Request;

class ApiController extends Controller
{

    public function getCompanyCustomer(Request $request)
    {
        $company = Company::find($request->company_id);
        $searchTerm = $request->search; // Or any search term

        $customers = $company->customers()
            ->where(function ($query) use ($searchTerm) {
                $query->where('first_name', 'like', '%' . $searchTerm . '%');
            })
            ->paginate(40);

        return response()->json($customers);

    }

    public function getCompanyOdooCustomer(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $odoo_customers = \App\Models\OdooDatabaseModels\OdooCustomer::select('id', 'odoo_id', 'user_id', 'name', 'email')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('email', 'like', '%' . $searchTerm . '%');
                })
                ->where('company_id', $company->id)
                ->paginate(10);

            return response()->json($odoo_customers);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }

    }

    public function getCompanyQuickBookCustomer(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $odoo_customers = QuickbookCustomer::select('id', 'qb_customer_id', 'full_name', 'email', 'company_name')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('full_name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('email', 'like', '%' . $searchTerm . '%');
                })
                ->where('merchant_company_id', $company->id)
                ->paginate(100);

            return response()->json($odoo_customers);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }

    }
    public function getCompanyOdooJournal(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $odoo_journals = \App\Models\OdooDatabaseModels\OdooJournal::select('id', 'odoo_id', 'user_id', 'name', 'code', 'type')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('code', 'like', '%' . $searchTerm . '%');
                })
                ->where('company_id', $company->id)
                ->paginate(10);

            return response()->json($odoo_journals);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }

    }
    public function getCompanyOdooProducts(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $odoo_products = \App\Models\OdooDatabaseModels\OdooProduct::select('id', 'odoo_id', 'user_id', 'name', 'list_price')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%');
                })
                ->where('company_id', $company->id)
                ->paginate(10);

            return response()->json($odoo_products);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }
    public function getCompanyQuickBookProducts(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $odoo_products = \App\Models\QBDatabaseModels\QuickbookItem::select('id', 'qb_item_id', 'user_id', 'name', 'unit_price')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%');
                })
                ->where('merchant_company_id', $company->id)
                ->paginate(10);

            return response()->json($odoo_products);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }
    public function getCompanyOdooAccounts(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $result = \App\Models\OdooDatabaseModels\OdooAccount::select('id', 'odoo_id', 'user_id', 'display_name')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('display_name', 'like', '%' . $searchTerm . '%');
                })
                ->where('company_id', $company->id)
                ->paginate(10);

            return response()->json($result);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }
    public function getCompanyOdooTaxes(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $result = \App\Models\OdooDatabaseModels\OdooTax::select('id', 'odoo_id', 'user_id', 'name')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%');
                })
                ->where('company_id', $company->id)
                ->paginate(10);

            return response()->json($result);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }
    public function getCompanyQuickBookTaxes(Request $request)
    {
        $company = Company::find($request->company_id);
        if ($company) {
            $searchTerm = $request->search;

            $result = \App\Models\QBDatabaseModels\QuickbookTaxCode::select('id', 'qb_tax_id', 'user_id', 'name', 'tax_percentage')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%');
                })
                ->where('merchant_company_id', $company->id)
                ->where('tax_hidden_state', 0)
                ->where('tax_active_state', 1)
                ->where('taxable', 1)
                ->paginate(10);

            return response()->json($result);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }
}
