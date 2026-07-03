<?php

namespace App\Console\Commands\API;

use App\Models\Service;
use Illuminate\Console\Command;

class GenerateServices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-services';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'this command will generate services and will be used in the merchant signup process.';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        /*
         * FOR SERVICE A
         * */
        $module = array();
        foreach (Service::$modules as $key => $value) {
            switch ($key) {
                case Service::$modules['plaid']:
                case Service::$modules['rainforest']:
                case Service::$modules['odoo']:
                case Service::$modules['quick_book']:
                    $module[$key] = true;
                    break;
                default:
                    $module[$key] = false;
                    break;
            }
        }
        $this->generateService('A', 'Offer Card & ACH payment options on your invoices', 'https://via.placeholder.com/150', '0.00', '0', 'merchant', $module);
        /*
         * FOR SERVICE B
         * */
        $module = array();
        foreach (Service::$modules as $key => $value) {
            switch ($key) {
                case Service::$modules['rainforest']:
                case Service::$modules['odoo']:
                case Service::$modules['quick_book']:
                case Service::$modules['package_subscription']:
                    $module[$key] = true;
                    break;
                default:
                    $module[$key] = false;
                    break;
            }
        }
        $this->generateService('B', 'Offer Net Terms (30, 60, 90) on your invoices for approved buyers', 'https://via.placeholder.com/150', '0.00', '0', 'merchant', $module);
        /*
         * FOR SERVICE C
         * */
        $module = array();
        foreach (Service::$modules as $key => $value) {
            switch ($key) {
                case Service::$modules['rainforest']:
                case Service::$modules['odoo']:
                case Service::$modules['plaid']:
                case Service::$modules['quick_book']:
                    $module[$key] = true;
                    break;
                default:
                    $module[$key] = false;
                    break;
            }
        }
        $this->generateService('C', 'Pay invoices using Card & ACH', 'https://via.placeholder.com/150', '0.00', '0', 'customer', $module,);
        /*
         * FOR SERVICE D
         * */
        $module = array();
        foreach (Service::$modules as $key => $value) {
            switch ($key) {
                case Service::$modules['odoo']:
                case Service::$modules['quick_book']:
                case Service::$modules['oatfi']:
                    $module[$key] = true;
                    break;
                default:
                    $module[$key] = false;
                    break;
            }
        }
        $this->generateService('D', 'Pay invoices using Net Terms to approved sellers', 'https://via.placeholder.com/150', '0.00', '0', 'customer', $module,);


    }

    protected function generateService($name, $description, $image, $price, $duration, $type, $modules)
    {
        $service = new \App\Models\Service();
        $service->name = $name;
        $service->description = $description;
        $service->image = $image;
        $service->price = $price;
        $service->duration = $duration;
        $service->type = $type;
        $service->modules = json_encode($modules);
        $service->save();
    }
}
