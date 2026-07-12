<?php

namespace App\Apps\CmsproWebsite\Controllers\Api;

use App\Apps\CmsproWebsite\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MessageApiController extends Controller
{
    protected $messageService;

    public function __construct(MessageService $messageService)
    {
        $this->messageService = $messageService;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:200',
            'content' => 'required|string|max:1000',
        ]);

        return response()->json($this->messageService->submit($validated));
    }
}
