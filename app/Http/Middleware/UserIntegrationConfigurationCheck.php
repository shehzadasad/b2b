<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use function Sodium\add;

class UserIntegrationConfigurationCheck
{
    use OatfiConnect;

    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = loggedInUser();
        if ($user->uuid == null) {
            $user->uuid = Str::uuid()->toString();
            $user->save();
        }

        $company = $user->company();

        if ($company) {
            if ($company->integration_json == null) {
                $company->integration_json = json_encode(Company::integration_Config);
                $company->save();
            } else {
                $companyIntegrations = json_decode($company->integration_json, true);
                $updated = false;
                foreach (Company::integration_Config as $configKey => $configValue) {
                    if (!isset($companyIntegrations[$configKey])) {
                        // Add the new integration configuration to the user's integrations
                        $companyIntegrations[$configKey] = $configValue;
                        $updated = true;
                    }
                }

                foreach ($companyIntegrations as $configKey => $configValue) {
                    if (!isset(Company::integration_Config[$configKey])) {
                        // Add the new integration configuration to the user's integrations
                        unset($companyIntegrations[$configKey]);
                        $updated = true;
                    }
                }


                if ($updated) {
                    $company->integration_json = json_encode($companyIntegrations);
                    $company->save();
                }
            }
            if (!$user->allow_user) {
                $json_config = json_decode($company->integration_json, true);
                foreach ($json_config as $key => $row) {
                    if ($user->login_type == "merchant") {
                        if (!$row['completed'] && !$row['optional']) {
                            if (($user->login_type != "merchant" && $key == "package_subscription") || $key == "rainforest") {
                                continue;
                            } else {
                                return redirect(url($user->login_type . '/onboarding'));
                            }
                        }
                    }

                }
            }
        }

        return $next($request);
    }


}

?>
