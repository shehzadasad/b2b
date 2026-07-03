<?php
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\User;
use Illuminate\Support\Facades\Log;


new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\CustomerIo;

    public $user;
    public $company;
    public $chosen_customer;
    public $customerInfo=null;


    // CC Tags
    public $ccTags = [];
    public $newCcTag = '';
    public $ccSuggestions = [];
    public $filteredCcSuggestions = [];
    public $showCcSuggestions = false;
    
    // BCC Tags
    public $bccTags = [];
    public $newBccTag = '';
    public $bccSuggestions = [];
    public $filteredBccSuggestions = [];
    public $showBccSuggestions = false;

    public $showFields;

    protected $listeners = ['customerChanged'];


    public function mount($chosen_customer)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->chosen_customer = $chosen_customer;
        $this->showFields = false;

        $this->dispatch('reinitialize');
    }

    public function customerChanged($value,$type=null)
    {
        $this->showFields = true;
        $customer_id = (int)$value;
        if($value!=0 && $type == 'qb'){
          $qb_customer_info = \App\Models\QBDatabaseModels\QuickbookCustomer::findorFail((int)$customer_id);  
            if($qb_customer_info){
                $this->customerInfo = User::where('email',$qb_customer_info->email)->first(); 
            }  
        }
        else if($type=='odoo' && $value!=0){
            $odoo_customer_info = \App\Models\OdooDatabaseModels\OdooCustomer::findorFail((int)$customer_id);  
            if($odoo_customer_info){
                $this->customerInfo = User::where('email',$odoo_customer_info->email)->first(); 
            }  
        }else{
            $this->customerInfo = User::findorFail((int)$customer_id);
        }
        if($this->customerInfo){
            $company_users = $this->customerInfo->company()->users()->get();
            $filteredUsers = $company_users->filter(function ($user) use ($customer_id) {
                return $user->id !== $customer_id;
            });
            $this->ccSuggestions = $filteredUsers->pluck('email')->toArray();
            $this->bccSuggestions = $filteredUsers->pluck('email')->toArray();

            $this->showFields = true;

        }

        $this->dispatch('ccSuggestionsUpdated', [
                'suggestions' => $this->ccSuggestions
            ]);
    }


    public function updatedNewCcTag()
    {
        if (strlen($this->newCcTag) > 0) {
            $this->filteredCcSuggestions = collect($this->ccSuggestions)
                ->filter(function ($item) {
                    return stripos($item, $this->newCcTag) !== false;
                })
                ->values()
                ->toArray();
            $this->showCcSuggestions = true;
        } else {
            $this->filteredCcSuggestions = [];
            $this->showCcSuggestions = false;
        }
    }


    public function updatedNewBccTag()
    {
        if (strlen($this->newBccTag) > 0) {
            $this->filteredBccSuggestions = collect($this->bccSuggestions)
                ->filter(function ($item) {
                    return stripos($item, $this->newBccTag) !== false;
                })
                ->values()
                ->toArray();
            $this->showBccSuggestions = true;
        } else {
            $this->filteredBccSuggestions = [];
            $this->showBccSuggestions = false;
        }
    }


    public function addCcTag($tag = null)
    {
        $tagToAdd = $tag ?? $this->newCcTag;

        if (!empty($tagToAdd)) {
            if (in_array($tagToAdd, $this->ccTags)) {
                // Notify user of duplicate
                $this->dispatch('alert_pop', 'error', 'This email is already added to CC.');
                return;
            }

            if (filter_var($tagToAdd, FILTER_VALIDATE_EMAIL)) {
                $this->ccTags[] = $tagToAdd;
                $this->newCcTag = '';
                $this->showCcSuggestions = false;
            } else {
                $this->dispatch('alert_pop', 'error', 'Please enter a valid email address for CC.');
            }
        }
        $this->dispatch('valuesForAdditionalEmailsFromChildComponent', [
            'cc_emails' => $this->ccTags,
            'bcc_emails' => $this->bccTags
        ]);
    }

    public function addBccTag($tag = null)
    {
        $tagToAdd = $tag ?? $this->newBccTag;
        if (!empty($tagToAdd) && !in_array($tagToAdd, $this->bccTags)) {
            // Email validation
            if (filter_var($tagToAdd, FILTER_VALIDATE_EMAIL)) {
                $this->bccTags[] = $tagToAdd;
                $this->newBccTag = '';
                $this->showBccSuggestions = false;
            } else {
                $this->dispatch('alert_pop', 'error', 'Please enter a valid email address for BCC');
            }
        }


        $this->dispatch('valuesForAdditionalEmailsFromChildComponent',[
            'cc_emails' => $this->ccTags,
            'bcc_emails' => $this->bccTags
        ]);
    }


    public function removeCcTag($index)
    {
        Log::info('remove cc tag');
        unset($this->ccTags[$index]);
        $this->ccTags = array_values($this->ccTags);
    }


    public function removeBccTag($index)
    {
        Log::info('remove bcc tag');
        unset($this->bccTags[$index]);
        $this->bccTags = array_values($this->bccTags);
    }
};
?>

<div class="col-12 d-flex justify-content-center align-items-start flex-col flex-md-row" id="additional_email_content">

    @include('layouts.includes.loader')

    <!-- CC Emails -->
    <div class="w-100" id="cc_email_content" style="display: none;" wire:ignore>
        <div class="mb-3">
            <label for="cc-input" style="font-size: 14px; font-weight: 600; color:#344054">CC</label>
            <div class="tags-input-wrapper" id="cc-div"></div>
        </div>
    </div>

    <!-- BCC Emails -->
    <div class="w-100 ms-md-3 mt-3 mt-md-0" id="bcc_email_content" style="display: none;" wire:ignore>
        <div class="mb-3">
            <label for="bcc-input" style="font-size: 14px; font-weight: 600; color:#344054">BCC</label>
            <div class="tags-input-wrapper" id="bcc-div"></div>
        </div>
    </div>
</div>

@script
<script>
      $(document).ready(function () {
        let ccSuggestions = [];
        let bccSuggestions = [];
        let ccTags = [];
        let bccTags = [];

        function initializeTagsInput(containerId, suggestionsArray, tagsArray) {
          const container = document.getElementById(containerId);
          let tags = [];
          const input = document.createElement("input");
          const suggestions = document.createElement("div");
          suggestions.classList.add("suggestions");
          input.setAttribute(
            "id",
            containerId === "cc-div" ? "cc-input" : "bcc-input"
          );
          input.setAttribute(
            "placeholder",
            containerId === "cc-div" ? "Add CC Email" : "Add BCC Email"
          );
          container.appendChild(input);
          container.appendChild(suggestions);

          container.addEventListener("click", () => input.focus());

          input.addEventListener("input", () => {
            suggestions.style.display = "block";
            const query = input.value.trim().toLowerCase();
            suggestions.innerHTML = "";

            if (query) {
              const filteredSuggestions = suggestionsArray.filter((email) =>
                email.toLowerCase().includes(query)
              );

              filteredSuggestions.forEach((email) => {
                const item = document.createElement("div");
                item.classList.add("suggestion-item");
                item.textContent = email;

                item.addEventListener("mousedown", (e) => {
                  if (email && validateEmail(email)) {
                    if (isDuplicateEmail(container, email)) {
                      alert("This email is already added.");
                      input.value = "";
                      return;
                    }
                    addTag(email);
                    input.value = "";
                    suggestions.innerHTML = "";
                    console.log(`${containerId} Tags:`, tagsArray);
                  } else {
                    alert("Invalid Email.");
                    input.value = "";
                    return;
                  }
                  console.log(`${containerId} Tags:`, tagsArray);
                });

                suggestions.appendChild(item);
              });
            }
          });

          input.addEventListener("focus", () => {
            suggestions.style.display = "block";
            suggestions.innerHTML = "";
            suggestionsArray.forEach((email) => {
              const item = document.createElement("div");
              item.classList.add("suggestion-item");
              item.textContent = email;

              item.addEventListener("mousedown", (e) => {
                if (email && validateEmail(email)) {
                  if (isDuplicateEmail(container, email)) {
                    alert("This email is already added.");
                    input.value = "";
                    return;
                  }
                  addTag(email);
                  input.value = "";
                  suggestions.innerHTML = "";
                  console.log(`${containerId} Tags:`, tagsArray);
                } else {
                  alert("Invalid Email.");
                  input.value = "";
                  return;
                }
                console.log(`${containerId} Tags:`, tagsArray);
              });

              suggestions.appendChild(item);
            });
          });

          input.addEventListener("keydown", (e) => {
            if (e.key === "Enter" || e.key === "," || e.key === " ") {
              e.preventDefault();
              suggestions.style.display = "block";
              const email = input.value.trim();
              if (email && validateEmail(email)) {
                if (isDuplicateEmail(container, email)) {
                  alert("This email is already added.");
                  input.value = "";
                  return;
                }
                addTag(email);
                input.value = "";
                suggestions.innerHTML = "";
                console.log(`${containerId} Tags:`, tagsArray);
              } else {
                alert("Invalid Email.");
                input.value = "";
                return;
              }
            } else if (e.key === "Backspace" && input.value === "") {
              if (tagsArray.length > 0) {
                removeTag(tagsArray[tagsArray.length - 1]);
                console.log(`${containerId} Tags:`, tagsArray);
              }
            }
          });

          input.addEventListener("focusout", (e) => {
            e.preventDefault();
            suggestions.style.display = "none";
            const email = input.value.trim();
            if (email && validateEmail(email)) {
              if (isDuplicateEmail(container, email)) {
                alert("This email is already added.");
                input.value = "";
                return;
              }
              addTag(email);
              input.value = "";
              suggestions.innerHTML = "";
              console.log(`${containerId} Tags:`, tagsArray);
            } else {
              input.value = "";
              return;
            }
          });

          function addTag(email) {
            if (!tagsArray.includes(email)) {
              tagsArray.push(email);

              const tag = document.createElement("div");
              tag.classList.add("tag");
              tag.innerHTML = `${email} <span class="remove-tag">&times;</span>`;

              Livewire.dispatch("valuesForAdditionalEmailsFromChildComponent", {
                cc_emails: ccTags,
                bcc_emails: bccTags,
              });

              tag.querySelector(".remove-tag").addEventListener("click", () => {
                removeTag(email);
                console.log(`${containerId} Tags:`, tagsArray);
              });

              container.insertBefore(tag, input);
            }
          }

          function removeTag(email) {
            const index = tagsArray.indexOf(email);
            if (index > -1) {
              tagsArray.splice(index, 1);
            }
            const tagElements = container.querySelectorAll(".tag");
            tagElements.forEach((tagElement) => {
              if (tagElement.textContent.includes(email)) {
                tagElement.remove();
              }
            });

            Livewire.dispatch("valuesForAdditionalEmailsFromChildComponent", {
              cc_emails: ccTags,
              bcc_emails: bccTags,
            });
          }

          function validateEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
          }

          function isDuplicateEmail(container, email) {
            const tags = container.querySelectorAll(".tag");
            return Array.from(tags).some((tag) =>
              tag.textContent.trim().startsWith(email)
            );
          }

          // Close the modal when clicking outside
          document.addEventListener("click", (event) => {
            if (!suggestions.contains(event.target) && event.target !== input) {
              suggestions.style.display = "none";
            } else {
              suggestions.style.display = "block";
            }
          });
        }

        Livewire.on("reinitialize", () => {
          console.log('wowwwwww');
          $("#additional_email_content").css("display", "flex");
        });

        // Listen for CC suggestions update from Livewire
        Livewire.on("ccSuggestionsUpdated", function (event) {
          if (event && event[0] && event[0].suggestions.length > 0) {
            event[0].suggestions.map((item) => {
              ccSuggestions.push(item);
              bccSuggestions.push(item);
            });
          }

          // Show the email content sections
          $("#cc_email_content").fadeIn();
          $("#bcc_email_content").fadeIn();
        });

        // Initialize for both CC and BCC fields
        initializeTagsInput("cc-div", ccSuggestions, ccTags);
        initializeTagsInput("bcc-div", bccSuggestions, bccTags);
      });
</script>
@endscript