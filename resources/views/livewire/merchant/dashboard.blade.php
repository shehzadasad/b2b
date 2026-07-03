<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {}; ?>

<div class="col-12 d-flex justify-content-center align-items-start">
    <div style="z-index: 9999; margin-top:10%"
        class="d-flex justify-content-center rounded shadow-2 border align-items-center position-absolute">
        <div class="col-12 py-3 px-md-4 px-3 bg-white rounded">
            <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                <div class="d-top-div">
                    <svg width="75" height="75" viewBox="0 0 75 75" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M20.8501 26.4001V23.6251C20.8501 19.2092 22.6043 14.9743 25.7268 11.8518C28.8493 8.72929 33.0843 6.9751 37.5001 6.9751C41.916 6.9751 46.151 8.72929 49.2735 11.8518C52.396 14.9743 54.1501 19.2092 54.1501 23.6251V26.4001H59.7001C60.4361 26.4001 61.142 26.6925 61.6624 27.2129C62.1828 27.7333 62.4751 28.4391 62.4751 29.1751V62.4751C62.4751 63.2111 62.1828 63.9169 61.6624 64.4373C61.142 64.9577 60.4361 65.2501 59.7001 65.2501H15.3001C14.5642 65.2501 13.8583 64.9577 13.3379 64.4373C12.8175 63.9169 12.5251 63.2111 12.5251 62.4751V29.1751C12.5251 28.4391 12.8175 27.7333 13.3379 27.2129C13.8583 26.6925 14.5642 26.4001 15.3001 26.4001H20.8501ZM56.9251 31.9501H18.0751V59.7001H56.9251V31.9501ZM34.7251 47.8564C33.6671 47.2455 32.8402 46.3026 32.3726 45.1739C31.9051 44.0451 31.823 42.7936 32.1393 41.6135C32.4555 40.4334 33.1522 39.3906 34.1215 38.6468C35.0908 37.9031 36.2784 37.5 37.5001 37.5C38.7219 37.5 39.9095 37.9031 40.8788 38.6468C41.848 39.3906 42.5448 40.4334 42.861 41.6135C43.1772 42.7936 43.0952 44.0451 42.6277 45.1739C42.1601 46.3026 41.3332 47.2455 40.2751 47.8564V54.1501H34.7251V47.8564ZM26.4001 26.4001H48.6001V23.6251C48.6001 20.6812 47.4307 17.8579 45.349 15.7762C43.2674 13.6946 40.444 12.5251 37.5001 12.5251C34.5562 12.5251 31.7329 13.6946 29.6513 15.7762C27.5696 17.8579 26.4001 20.6812 26.4001 23.6251V26.4001Z"
                            fill="#FF007A" />
                    </svg>
                </div>
                <div class="w-100 text-center mt-3 c-card-header">
                    Under Development
                </div>
                <div class="w-100 text-center mt-2 sub-section-text">
                    Really Sorry for the inconvenience, this page is Under Development!
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 bg-white rounded mt-3 position-relative">
        <div style="filter: blur(10px)" class="w-100 d-flex justify-content-center align-items-center flex-col">
            <img src="{{ url('/assets/images/d1.png') }}" alt="" class="img-fluid">
            {{-- <img src="{{ url('/assets/images/d2.png') }}" alt="" class="img-fluid mt-3"> --}}
            <img src="{{ url('/assets/images/d3.png') }}" alt="" class="img-fluid mt-3">
        </div>
    </div>
</div>
