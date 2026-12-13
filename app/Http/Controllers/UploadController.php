<?php

namespace App\Http\Controllers;

use App\Models\DtrUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /** Streams the scanned DTR image to its owner, or to a head/coordinator who may view that scholar. */
    public function show(Request $request, DtrUpload $upload)
    {
        $me = $request->user();
        abort_unless($upload->user_id === $me->id || $me->canViewScholar($upload->user), 403);

        return response()->file(Storage::path($upload->path));
    }

    public function destroy(Request $request, DtrUpload $upload)
    {
        abort_unless($upload->user_id === $request->user()->id, 403);
        Storage::delete($upload->path);
        $upload->delete(); // entries stay, they just lose the link to the image

        return back()->with('status', 'Scanned file removed.');
    }
}
