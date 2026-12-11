<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Models\ConsultationVideoRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class VideoController extends Controller
{
    public function connect(Request $request, int $consultation): JsonResponse
    {
        $data = $this->input($request, ['consent' => ['accepted']]);

        return response()->json(ConsultationVideoRoom::connect($request->user(), $consultation, $data['client']));
    }

    public function poll(Request $request, int $consultation): JsonResponse
    {
        return response()->json(ConsultationVideoRoom::poll($request->user(), $consultation, $this->input($request)['client']));
    }

    public function signal(Request $request, int $consultation): JsonResponse
    {
        $data = $this->input($request, [
            'generation' => ['required', 'uuid'],
            'kind' => ['required', 'in:offer,answer'],
            'sdp' => ['required', 'string', 'max:32768'],
        ]);

        return response()->json(ConsultationVideoRoom::signal($request->user(), $consultation, $data['client'], $data['generation'], $data['kind'], $data['sdp']));
    }

    public function disconnect(Request $request, int $consultation): Response
    {
        ConsultationVideoRoom::disconnect($request->user(), $consultation, $this->input($request)['client']);

        return response()->noContent();
    }

    private function input(Request $request, array $extra = []): array
    {
        // Never flash signaling messages or client credentials to the session.
        $validator = Validator::make($request->only(array_keys($extra + ['client' => []])), [
            'client' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ] + $extra);
        abort_if($validator->fails(), 422);

        return $validator->validated();
    }
}
