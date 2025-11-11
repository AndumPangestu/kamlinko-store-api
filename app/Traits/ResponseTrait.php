<?php

namespace App\Traits;

use App\Http\Resources\UserResource;
use Illuminate\Http\Exceptions\HttpResponseException;

trait ResponseTrait
{
    /**
     * Success response formatter
     *
     * @uses return error response
     * @param string  $message
     * @param mixed  $data
     *
     * @return array|object
     */
    /**
     * return success response.
     *
     * @param $message
     * @param $data
     *
     * @return \Illuminate\Http\Response
     */
    public function sendSuccess($statusCode = null, $data = null, $message = null, $pagination = null)
    {

        $response = [
            'status' => $statusCode,
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        // Tambahkan `paginate` jika tidak null
        if (!is_null($pagination)) {
            $response['pagination'] = $pagination;
        }

        // Return respons JSON
        return response()->json($response, $statusCode);
    }



    /**
     * return error response.
     *
     * @param $message
     * @param $data
     *
     * @return \Illuminate\Http\Response
     */
    public function SendError($statusCode = null, $error = null, $message = null)
    {

        $response['code'] = $statusCode;
        $response['success'] = false;
        $response['message'] = $message;
        $response['error'] = (!is_null($error)) ? $error : null;

        throw new HttpResponseException(response($response, $statusCode));
    }



    /**
     * Cast data into object
     * @param $response
     * @return object
     */
    private function castToObject($response)
    {
        return (object) $response;
    }
}
