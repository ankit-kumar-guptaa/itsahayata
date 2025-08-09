<?php
namespace Core;

class BillingCalculator {
    
    private static $planPrices = [
        'basic' => 2999,
        'standard' => 4999,
        'premium' => 7999,
        'enterprise' => 12999
    ];
    
    public static function calculateAmount($plan, $billingCycle = 'monthly', $customDiscount = 0) {
        $basePrice = self::$planPrices[$plan] ?? 0;
        
        $multiplier = 1;
        $discount = 0;
        
        switch ($billingCycle) {
            case 'monthly':
                $multiplier = 1;
                $discount = 0;
                break;
                
            case 'quarterly':
                $multiplier = 3;
                $discount = 0.10; // 10% discount
                break;
                
            case 'yearly':
                $multiplier = 12;
                $discount = 0.20; // 20% discount
                break;
                
            default:
                $multiplier = 1;
                $discount = 0;
        }
        
        // Calculate base amount
        $amount = $basePrice * $multiplier;
        
        // Apply billing cycle discount
        $amount = $amount * (1 - $discount);
        
        // Apply custom discount
        if ($customDiscount > 0) {
            $amount = $amount * (1 - ($customDiscount / 100));
        }
        
        return round($amount, 2);
    }
    
    public static function getMonthlyEquivalent($plan, $billingCycle, $customDiscount = 0) {
        $totalAmount = self::calculateAmount($plan, $billingCycle, $customDiscount);
        
        $months = [
            'monthly' => 1,
            'quarterly' => 3,
            'yearly' => 12
        ];
        
        $monthCount = $months[$billingCycle] ?? 1;
        
        return round($totalAmount / $monthCount, 2);
    }
    
    public static function getPlanFeatures($plan) {
        $features = [
            'basic' => [
                'students' => 100,
                'teachers' => 10,
                'storage' => '1 GB',
                'features' => ['Student Management', 'Teacher Management', 'Attendance', 'Basic Reports']
            ],
            'standard' => [
                'students' => 500,
                'teachers' => 50,
                'storage' => '5 GB',
                'features' => ['All Basic Features', 'Exams & Results', 'Fee Management', 'Library Management']
            ],
            'premium' => [
                'students' => 1000,
                'teachers' => 100,
                'storage' => '10 GB',
                'features' => ['All Standard Features', 'SMS Notifications', 'Transport Management', 'Advanced Reports']
            ],
            'enterprise' => [
                'students' => 'Unlimited',
                'teachers' => 'Unlimited',
                'storage' => '50 GB',
                'features' => ['All Premium Features', 'API Access', 'Custom Integrations', 'Priority Support']
            ]
        ];
        
        return $features[$plan] ?? $features['basic'];
    }
    
    public static function getDiscountInfo($billingCycle) {
        $info = [
            'monthly' => [
                'discount' => 0,
                'description' => 'Pay monthly',
                'badge_class' => 'bg-secondary'
            ],
            'quarterly' => [
                'discount' => 10,
                'description' => 'Save 10% - Pay for 3 months',
                'badge_class' => 'bg-success'
            ],
            'yearly' => [
                'discount' => 20,
                'description' => 'Save 20% - Pay for 12 months',
                'badge_class' => 'bg-success'
            ]
        ];
        
        return $info[$billingCycle] ?? $info['monthly'];
    }
}
