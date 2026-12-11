<?php

namespace Tests\Feature;

use Tests\TestCase;

class SoloProjectProposalTest extends TestCase
{
    public function test_proposal_route_exists(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('proposals.create')
        );
    }
}
