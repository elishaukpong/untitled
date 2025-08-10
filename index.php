<?php
require_once 'vendor/autoload.php';

include './HubspotService.php';

$hubspot = new HubspotService();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome Page</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Start of HubSpot Embed Code -->
    <script type="text/javascript" id="hs-script-loader" async defer src="//js-na3.hs-scripts.com/342074705.js"></script>
    <!-- End of HubSpot Embed Code -->

    <script type="text/javascript">
        window._hsq = window._hsq || [];

        window._hsq.push(["identify", {
            name: 'John',
            email: 'ish@gm.com'
        }]);
    </script>

    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding-top: 50px;
        }

        h1 {
            margin-bottom: 40px;
        }

        button {
            padding: 10px 20px;
            margin: 10px;
            font-size: 16px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<h1>Welcome to Our Page</h1>

<button onclick="actionOne()"
        id="sponsored-product-{{ $sponsordProduct->id }}"
        product_id="{{ $sponsordProduct->id }}"
        data-product-id="null"
        is_logged_in="{{ Auth::check() ? 1 : 0 }}"
        data="list-add-to-cart"
        class="btn-cart btn btn-rounded btn-warning __add_to_cart position-relative sponsored_cart"
        title="Add To Cart"
>Action One</button>
<button onclick="actionTwo()">Action Two</button>
<button onclick="actionThree()">Action Three</button>
<button onclick="actionFour()">Action Four</button>
<button onclick="actionFive()">Action Five</button>

<script>
    async function trackServerEvent(eventName, properties) {
        try {
            const response = await fetch('./track_event.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    eventName: eventName,
                    properties: properties
                })
            });

            return await response.json();
        } catch (error) {
            console.error('Error tracking event:', error);
            return false;
        }
    }

    function actionOne() {
        // window._hsq.push([
        //     'trackCustomBehavioralEvent',
        //     {
        //         name: 'pe342074705_add_to_cart',
        //         properties: {
        //             tea: 'hi',
        //             bread: 'hello'
        //         }
        //     }
        // ]);
        trackServerEvent('pe341539612_placed_order', {
            dealname: 'Coupon Used - SUMMER2024',
            dealstage: 'closedwon',
            amount: '3000',
            domain: 'ca',
            email: 'example.com',
        });
    }

    // ... similar updates for other action functions ...
</script>

</body>
</html>