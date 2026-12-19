<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CRM\TagService;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function __construct(
        private readonly TagService $tagService
    ) {
    }

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->tagService->listEnabledTags(),
        ]);
    }
}
