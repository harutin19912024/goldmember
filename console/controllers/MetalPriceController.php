<?php

namespace console\controllers;

use yii\console\Controller;
use common\models\MetalPriceReal;
use backend\models\Metals;
use backend\models\Currencies;
use Yii;

class MetalPriceController extends Controller
{
    
    //const API_KEY = 'goldapi-bq8slytuo6j0-io';
    const API_KEY = 'goldapi-14sb4b19m8ngvkp2-io';

    /**
     * Fetch metal prices and store them in the database.
     *
     * @param string $metalCode e.g. XAU, XAG, XPD, XPT
     * @param string $currencyCode e.g. USD
     */
    public function actionFetch($metalCode = 'XAU', $currencyCode = 'USD')
    {
        $metal = Metals::find()->where(['symbol' => $metalCode])->one();
        $currency = Currencies::find()->where(['code' => $currencyCode])->one();

        if (!$metal || !$currency) {
            $msg = "Invalid metal or currency code: $metalCode / $currencyCode";
            Yii::error($msg, __METHOD__);
            echo $msg . "\n";
            return 1;
        }

        $response = $this->getMetalPrice($metalCode, $currencyCode);

        $model = new MetalPriceReal();
        $model->metal_id = $metal->id;
        $model->currency_id = $currency->id;
        $model->created_date = new \yii\db\Expression('NOW()');
        // request_data is a TEXT column holding the raw JSON (the same shape
        // updateExchange.php writes); every reader json_decodes it.
        $model->request_data = json_encode($response);
        $model->request_error = isset($response['error']) ? (string)$response['error'] : null;

        if ($model->save()) {
            $msg = "Metal price saved successfully for {$metalCode}/{$currencyCode}";
            Yii::info($msg, __METHOD__);
            echo $msg . "\n";
        } else {
            $msg = "Failed to save metal price for {$metalCode}/{$currencyCode}. Errors: " . json_encode($model->getErrors());
            Yii::error($msg, __METHOD__);
            echo $msg . "\n";
        }

        return 0;
    }

    private function getMetalPrice($symbol = 'XAU', $currency = 'USD')
    {
        $headers = [
            'x-access-token: ' . self::API_KEY,
            'Content-Type: application/json'
        ];

        $url = "https://www.goldapi.io/api/{$symbol}/{$currency}";
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error) {
            Yii::error("cURL error fetching {$symbol}/{$currency}: $error", __METHOD__);
            return ['error' => $error];
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            Yii::error("Unreadable API response for {$symbol}/{$currency}: " . substr((string)$response, 0, 200), __METHOD__);
            return ['error' => 'Unreadable API response'];
        }

        Yii::info("API call successful: {$symbol}/{$currency}", __METHOD__);
        return $data;
    }
}