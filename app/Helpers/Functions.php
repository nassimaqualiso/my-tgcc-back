<?php

/**
 * Success response method
 *
 * @param $data
 * @param $message
 * @return \Illuminate\Http\JsonResponse
 */
function sendResponse($data, $message = null, $code = 200)
{
    $response = [
        'data' => $data,
        'message' => $message,
    ];

    return response()->json($response, $code);
}

/**
 * Return error response
 *
 * @param       $error
 * @param array $errorMessages
 * @param int   $code
 * @return \Illuminate\Http\JsonResponse
 */
function sendError($error, $errorMessages = [], $code = 400)
{
    $response = [
        'message' => $error,
        'data' => $errorMessages,
    ];

    return response()->json($response, $code);
}

function translateHeader($headers)
{
    foreach ($headers as $idx => $header) {
        $headers[$idx] = __($header);
    }
    return $headers;
}
