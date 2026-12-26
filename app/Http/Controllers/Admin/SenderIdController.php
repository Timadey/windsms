<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectSenderIdRequest;
use App\Models\SenderId;
use App\Services\SenderIdService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SenderIdController extends Controller
{
    public function __construct(
        private SenderIdService $senderIdService
    ) {}

    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = SenderId::with('user')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $senderIds = $query->paginate(20);

        return Inertia::render('admin/senderIds/index', [
            'senderIds' => $senderIds,
            'currentStatus' => $status,
        ]);
    }

    public function approve(SenderId $senderId)
    {
        try {
            $this->senderIdService->approveSenderId($senderId);
        } catch (\Exception $e) {
            return back()->with('error', $this->reason($e));
        }

        return redirect()->back()
            ->with('success', "Sender ID '{$senderId->sender_id}' has been approved.");
    }

    /**
     * Record whether the corporate route supplier has approved a sender ID.
     */
    public function toggleCorporate(SenderId $senderId)
    {
        abort_unless($senderId->is_approved, 422, 'Approve the sender ID first.');

        $senderId->update(['corporate_approved_at' => $senderId->corporate_approved_at ? null : now()]);

        return redirect()->back()->with('success', $senderId->corporate_approved_at
            ? "Sender ID '{$senderId->sender_id}' can now use the corporate route."
            : "Sender ID '{$senderId->sender_id}' can no longer use the corporate route.");
    }

    public function reject(RejectSenderIdRequest $request, SenderId $senderId)
    {
        $this->senderIdService->rejectSenderId(
            $senderId,
            $request->validated()['reason']
        );

        return redirect()->back()
            ->with('success', "Sender ID '{$senderId->sender_id}' has been rejected.");
    }

    public function destroy(SenderId $senderId)
    {
        $senderId->delete();

        return redirect()->back()
            ->with('success', 'Sender ID deleted successfully.');
    }
}
