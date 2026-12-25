<?php
return ['razorpay'=>['enabled'=>env('RAZORPAY_ENABLED',false),'key'=>env('RAZORPAY_KEY')],'meta'=>['enabled'=>env('META_MESSAGING_ENABLED',false),'token'=>env('META_ACCESS_TOKEN')],'youtube'=>['enabled'=>env('YOUTUBE_ENABLED',false),'client_id'=>env('YOUTUBE_CLIENT_ID')],'instagram'=>['enabled'=>env('INSTAGRAM_ENABLED',false),'token'=>env('INSTAGRAM_ACCESS_TOKEN')]];
