<?php
use App\Livewire\Forms\LoginForm;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Traits\CustomerIo;

new #[Layout('layouts.guest')] class extends Component {
    use CustomerIo;
    public LoginForm $form;
    public $user;
    public $customer_io_anonymous_id;
    public $remember_me = false;
    public $pageName = 'Login';

    protected $listeners = [
        'updateAnonymousIdFn' => 'updateAnonymousId',
    ];
    public function mount()
    {
        if (session()->has('email')) {
            $this->form->email = session('email');
        }
    }

    public function updateAnonymousId($id, $userAgent, $preferredLanguage, $latitude, $longitude)
    {
        $anonymousId = Session::get('anonymousId');
        if (!$anonymousId) {
            Session::put('anonymousId', $id);
            $this->customer_io_anonymous_id = $id;
        } else {
            $this->customer_io_anonymous_id = $anonymousId;
        }
        // Update the Livewire property with the provided ID

        $attributesArray = ['userAgent' => $userAgent, 'preferredLanguage' => $preferredLanguage, 'latitude' => $latitude, 'longitude' => $longitude];

        $customerIoResponse = $this->trackAnonymousPageEvent($this->customer_io_anonymous_id, $this->pageName, $attributesArray);
    }

    public function toggleRememberMe()
    {
        $loginRememberCheckbox = false;
        $attributesArray = [];
        if ($this->remember_me) {
            $eventName = 'RememberMeChecked';
            $loginRememberCheckbox = true;
            $attributesArray = ['login_remember_checkbox' => $loginRememberCheckbox, 'pageName' => 'Login'];
            $customerIoResponse = $this->trackAnonymousEvent($this->customer_io_anonymous_id, $eventName, $attributesArray);
        } else {
            $eventName = 'RememberMeUnChecked';
            $attributesArray = ['login_remember_checkbox' => $loginRememberCheckbox, 'pageName' => 'Login'];
            $customerIoResponse = $this->trackAnonymousEvent($this->customer_io_anonymous_id, $eventName, $attributesArray);
        }
    }

    public function registerBtnClick()
    {
        $eventName = 'RegisterNowButtonClick';
        $attributesArray = ['pageName' => 'Login'];
        $customerIoResponse = $this->trackAnonymousEvent($this->customer_io_anonymous_id, $eventName, $attributesArray);
        return redirect()->to(route('register'));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $eventName = 'LoginButtonClick';
        $attributesArray = ['email' => $this->form->email, 'password' => $this->form->password, 'pageName' => 'Login'];
        $customerIoResponse = $this->trackAnonymousEvent($this->customer_io_anonymous_id, $eventName, $attributesArray);
        $this->validate();

        $this->form->authenticate($this->customer_io_anonymous_id);

        Session::regenerate();

        if (loggedInUser()->login_type_remember == 0 && loggedInUser()->type == 'merchant') {
            $id = loggedInUser()->id;
            auth()->logout();
            Session::regenerate();
            $this->redirect(route('login.type', encrypt($id)));
        } else {
            $user = loggedInUser();
            $eventName = 'LoggedInSuccessfully';
            $attributesArray = ['email' => $this->form->email, 'password' => $this->form->password, 'pageName' => 'Login', 'anonymousId' => $this->customer_io_anonymous_id];
            try {
                $customerIoResponse = $this->trackEvent($user->id, $eventName, $attributesArray);
                $createUserResponse = $this->createUser($user, $this->customer_io_anonymous_id,$user->company()->company_name);
            } catch (\Exception $exception) {
                Log::error('Exception while logging customerio events login page - ' . $exception->getMessage());
            }

            $this->redirectIntended(url($user->login_type . '/onboarding'));

            //            $this->redirectIntended(default: RouteServiceProvider::HOME);
        }
    }
}; ?>
<div>


    @include('auth.includes.heading_and_support_text', [
        'heading' => ' Welcome to Harvv’s B2B Financing Portal',
        'supporting_text' => 'Please enter your email address and password to login',
    ])

    <form wire:submit="login">
        <!-- Email Address -->
        <div>
            <x-text-input wire:model="form.email" id="email" class="block mt-1 w-full" type="email" name="email"
                required autofocus autocomplete="username" placeholder="Your Email" value="{{ session('email', old('email')) }}"/>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">

            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full" type="password"
                name="password" placeholder="Your Password" required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />

            <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id"
                wire:model="customer_io_anonymous_id">


            <div class="mt-3 d-flex justify-content-between">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" name="rememberMe" id="rememberMe"
                        wire:model="remember_me" wire:click="toggleRememberMe" />
                    <label class="custom-control-label remember-me-label" for="rememberMe">Remember Me</label>
                </div>
                <p class="forget-password"><a class="sign-in-text" href="{{ route('password.request') }}">Forgot
                        password?</a></p>
            </div>
            <!-- Remember Me -->
        </div>
        <div class="mt-1 d-flex gap-15 justify-content-between">
            <button type="submit" class="w-100 btn text-center continue-btn">
                Continue
            </button>
        </div>
        <p class="text-center mt-2">
            Don’t have an account yet?
            <a wire:click="registerBtnClick" class="sign-in-text">Register now</a>
        </p>

    </form>

</div>
@script
    <script>
        document.addEventListener('livewire:initialized', function() {
            // Check if anonymous ID already exists in local storage
            let anonymousId = localStorage.getItem('anonymousId');
            //console.log('anonymousId',anonymousId);

            const element = document.getElementById('customer_io_anonymous_id');


            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

            element.value = anonymousId;

            // Retrieve screen resolution
            /*const screenWidth = screen.width;
            const screenHeight = screen.height;

            console.log('screen width',screenWidth);
            console.log('screen height',screenHeight);

            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;

            console.log('viewport width',viewportWidth);
            console.log('viewport height',viewportHeight);

            const devicePixelRatio = window.devicePixelRatio;

            console.log('device pixel ratio',devicePixelRatio);*/

            const userAgent = navigator.userAgent;
            const preferredLanguage = navigator.language;

            // Retrieve geographical location (requires user consent)
            navigator.geolocation.getCurrentPosition(
                position => {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
                    //console.log('Geolocation data received:', latitude, longitude);

                    // Dispatch update with geolocation data
                    dispatchUpdate(element.value, userAgent, preferredLanguage, latitude, longitude);
                },
                error => {
                    //console.error('Error retrieving geolocation:', error);

                    // Dispatch update with null latitude and longitude
                    dispatchUpdate(element.value, userAgent, preferredLanguage, null, null);
                }
            );

            // Function to dispatch update with appropriate data
            function dispatchUpdate(id, userAgent, preferredLanguage, latitude, longitude) {
                const data = {
                    id: id, // Assuming 'anonymousId' should be replaced with an actual value
                    userAgent: userAgent,
                    preferredLanguage: preferredLanguage,
                    latitude: latitude,
                    longitude: longitude
                };

                // Dispatch update using $wire or any appropriate method
                $wire.dispatch('updateAnonymousIdFn', data);
            }

            // Function to generate a unique ID (example)
            function generateUniqueId() {
                return 'anon_' + Math.random().toString(36).substr(2, 9); // Example unique ID generation
            }
        });
    </script>
@endscript
