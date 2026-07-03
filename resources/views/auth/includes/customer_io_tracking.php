<script>
    const parentUrl = window.location.origin;
    const apiUrl = parentUrl+'/api/customer-io-events';
    let anonymousId = null;
    // Function to generate a unique ID (example)
    function generateUniqueId() {
            return 'anon_' + Math.random().toString(36).substr(2, 9); // Example unique ID generation
    }

    function trackCustomerEvent(eventName, attributesArray,flag){

        anonymousId = localStorage.getItem('anonymousId');
        // Generate a new anonymous ID if it doesn't exist
        if (!anonymousId) {
            anonymousId = generateUniqueId(); // Implement your unique ID generation logic
            localStorage.setItem('anonymousId', anonymousId);
        }

        let apiUrl = parentUrl+'/api/customer-io-events';

            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

        const requestBody = {
            id: anonymousId,
            eventName: eventName,
            attributesArray: attributesArray,
            flag: flag
            };


        fetch(apiUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json' // Specify content type as JSON
        },
        body: JSON.stringify(requestBody) // Convert the request body to JSON string
        })
        .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        // Check content type before parsing JSON
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return response.json(); // Parse JSON if content-type is JSON
        } else {
            throw new Error('Invalid content-type. Expected application/json');
        }
        
        })
        .then(data => {
        console.log('POST request successful:', data);
        })
        .catch(error => {
        console.error('Error making POST request:', error);
        });
    }

    function pullDeviceIpInfo(){
        const userAgent = navigator.userAgent;
        const preferredLanguage = navigator.language;
        let latitude = null;
        let longitude = null;

        // Retrieve geographical location (requires user consent)
        navigator.geolocation.getCurrentPosition(
            position => {
                latitude = position.coords.latitude;
                longitude = position.coords.longitude;
                //console.log('Geolocation data received:', latitude, longitude);

                // Dispatch update with geolocation data
            },
            error => {
                console.error('Error retrieving geolocation:', error);

                // Dispatch update with null latitude and longitude
            });

            let attributesObject = {
            userAgent: userAgent,
            preferredLanguage: preferredLanguage,
            latitude: latitude,
            longitude: longitude
            };

            return attributesObject;
    }
</script>