<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DetectionController extends Controller
{
    public function index()
    {
        return view('detect');
    }

    public function analyze(Request $request)
    {
        $request->merge(['crop' => $request->input('crop', 'tomato')]);
        $data = $request->validate(['crop' => ['required', 'string', 'in:tomato'], 'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        try {
            $response = Http::connectTimeout(config('services.crop_ai.connect_timeout'))->timeout(config('services.crop_ai.timeout'))
                ->attach('file', file_get_contents($data['image']->getRealPath()), 'tomato-leaf.'.$data['image']->extension())
                ->post(rtrim(config('services.crop_ai.url'), '/').'/predict', ['crop' => 'tomato']);
        } catch (ConnectionException $exception) {
            Log::warning('Tomato inference connection failed', ['type' => get_class($exception)]);
            throw ValidationException::withMessages(['image' => 'The analysis service could not be reached. Keep your photo selected and try again shortly.']);
        }
        if (! $response->successful()) {
            $detail = $response->json('detail');
            $message = in_array($response->status(), [413, 422]) && is_string($detail) && mb_strlen($detail) < 400 ? $detail : 'The model is not ready to analyze this photo. Please try again shortly.';
            throw ValidationException::withMessages(['image' => $message]);
        }
        $result = $response->json();
        $rules = [
            'label' => 'required|string', 'crop' => 'required|string', 'disease' => 'required|string', 'confidence' => 'required|numeric|between:0,1', 'uncertain' => 'required|boolean',
            'selected_crop' => 'required|in:tomato', 'top_predictions' => 'required|array|size:3',
            'top_predictions.*.label' => 'required|string', 'top_predictions.*.display_label' => 'required|string', 'top_predictions.*.confidence' => 'required|numeric|between:0,1',
        ];
        if (! is_array($result) || Validator::make($result, $rules)->fails()) {
            throw ValidationException::withMessages(['image' => 'The model returned an incomplete result. Please try again.']);
        }
        foreach ([$result, ...$result['top_predictions']] as $match) {
            if (! in_array($match['label'], config('crops.tomato.classes'), true)) {
                throw ValidationException::withMessages(['image' => 'The analysis did not return a supported tomato condition. Please retake a tomato leaf photo.']);
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['prediction' => $result, 'html' => view('partials.prediction', ['result' => $result])->render()]);
        }

        return redirect()->route('detect')->with('prediction', $result);
    }

    public function health()
    {
        try {
            $response = Http::connectTimeout(3)->timeout(10)->get(rtrim(config('services.crop_ai.url'), '/').'/health');
            $status = $response->json('status');
            if ($response->successful() && in_array($status, ['loading', 'ready', 'error'])) {
                return response()->json(['status' => $status]);
            }
        } catch (ConnectionException) {
            // Private connection details stay out of the response.
        }

        return response()->json(['status' => 'offline'], 503);
    }
}
