<?php

namespace VentureDrake\SiteKit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use VentureDrake\SiteKit\Robots\RobotsTxt;

class RobotsController
{
    public function __invoke(Request $request): Response
    {
        return response(RobotsTxt::for($request->getHost()), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
