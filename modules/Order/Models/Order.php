<?php

namespace Modules\Order\Models;

use App\Models\User;
use Modules\Store\Models\Store;
use Modules\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,};
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use SoftDeletes;

    // 1. الحقول القابلة للتعبئة
    protected $fillable = [
        'tenant_id',
        'store_id',
        'user_id', // المستخدم (الكاشير) اللي عمل الطلب
        'customer_id', // العميل (اختياري)
        'order_number',
        'type', // dine_in, takeaway, delivery
        'status',
        'payment_status',
        'subtotal',
        'tax',
        'discount',
        'total',
        'payment_methods', // طرق الدفع المتعددة (JSON)
        'notes',
        'table_number', // للمطاعم
        'customer_name', // اسم العميل (للطلبات الخارجية)
        'customer_phone', // تليفون العميل
        'customer_address', // عنوان العميل (للتوصيل)
        'delivery_fee', // رسوم التوصيل
        'completed_at',
        'cancelled_at',
        'cancelled_reason',
        'metadata', // بيانات إضافية مرنة
    ];

    // 2. التحويلات (Casts)
    protected $casts = [
        'payment_methods' => 'array',
        'metadata' => 'array',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // 3. الثوابت (Constants) للقيم المحددة
    const TYPE_DINE_IN = 'dine_in';
    const TYPE_TAKEAWAY = 'takeaway';
    const TYPE_DELIVERY = 'delivery';

    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    const PAYMENT_UNPAID = 'unpaid';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_PARTIALLY_PAID = 'partially_paid';
    const PAYMENT_REFUNDED = 'refunded';

// 4. العلاقات (Relationships)

    /**
     * العلاقة مع الـ Tenant
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * العلاقة مع الـ Store (الفرع)
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * العلاقة مع الـ User (الكاشير)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault([
            'name' => 'System',
        ]);
    }

    /**
     * العلاقة مع العميل (Customer)
     */
    // public function customer(): BelongsTo
    // {
    //     return $this->belongsTo(Customer::class);
    // }

    /**
     * العلاقة مع items (منتجات الطلب)
     */
    // public function items(): HasMany
    // {
    //     return $this->hasMany(OrderItem::class);
    // }

    /**
     * العلاقة مع المعاملات المالية (Payments)
     */
    // public function payments(): HasMany
    // {
    //     return $this->hasMany(Payment::class);
    // }

    /**
     * العلاقة مع الشحن (Shipment)
     */
    // public function shipment(): HasOne
    // {
    //     return $this->hasOne(Shipment::class);
    // }

    /**
     * العلاقة مع الـ Refunds
     */
    // public function refunds(): HasMany
    // {
    //     return $this->hasMany(Refund::class);
    // }

// 5. Accessors & Mutators

    /**
     * الحصول على رقم الطلب منسق
     */
    public function getFormattedOrderNumberAttribute(): string
    {
        return '#' . $this->order_number;
    }

    /**
     * الحصول على نوع الطلب بالعربية
     */
    public function getTypeNameAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_DINE_IN => 'داخل المطعم',
            self::TYPE_TAKEAWAY => 'طلبات خارجية',
            self::TYPE_DELIVERY => 'توصيل',
            default => $this->type,
        };
    }

    /**
     * الحصول على حالة الطلب بالعربية
     */
    public function getStatusNameAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'قيد الانتظار',
            self::STATUS_PROCESSING => 'قيد التحضير',
            self::STATUS_COMPLETED => 'مكتمل',
            self::STATUS_CANCELLED => 'ملغي',
            self::STATUS_REFUNDED => 'مسترجع',
            default => $this->status,
        };
    }

    /**
     * الحصول على حالة الدفع بالعربية
     */
    public function getPaymentStatusNameAttribute(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_UNPAID => 'غير مدفوع',
            self::PAYMENT_PAID => 'مدفوع',
            self::PAYMENT_PARTIALLY_PAID => 'مدفوع جزئياً',
            self::PAYMENT_REFUNDED => 'مسترجع',
            default => $this->payment_status,
        };
    }

    /**
     * تحديد هل الطلب قابل للإلغاء؟
     */
    public function getIsCancellableAttribute(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
        ]);
    }

    /**
     * تحديد هل الطلب قابل للاسترجاع؟
     */
    public function getIsRefundableAttribute(): bool
    {
        return $this->status === self::STATUS_COMPLETED &&
            $this->payment_status === self::PAYMENT_PAID &&
            $this->completed_at?->diffInDays(now()) <= 7;
    }

    // 6. Scopes (للفلترة)

    /**
     * فلترة الطلبات المعلقة
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * فلترة الطلبات المكتملة
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * فلترة الطلبات المدفوعة
     */
    public function scopePaid($query)
    {
        return $query->where('payment_status', self::PAYMENT_PAID);
    }

    /**
     * فلترة طلبات اليوم
     */
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * فلترة طلبات فترة زمنية
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * فلترة حسب الفرع
     */
    public function scopeInStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * فلترة حسب الكاشير
     */
    public function scopeByCashier($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // 7. Helper Methods

    /**
     * حساب الإجمالي (يتم تلقائياً قبل الحفظ)
     */
    public function calculateTotal(): void
    {
        $this->subtotal = $this->items->sum(function ($item) {
            return $item->price * $item->quantity;
        });

        $this->total = $this->subtotal + $this->tax + ($this->delivery_fee ?? 0) - $this->discount;
    }

    /**
     * تحديث حالة الدفع بناءً على المدفوعات
     */
    public function updatePaymentStatus(): void
    {
        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');

        if ($totalPaid >= $this->total) {
            $this->payment_status = self::PAYMENT_PAID;
        } elseif ($totalPaid > 0) {
            $this->payment_status = self::PAYMENT_PARTIALLY_PAID;
        } else {
            $this->payment_status = self::PAYMENT_UNPAID;
        }

        $this->saveQuietly();
    }

    /**
     * إضافة دفعة للطلب
     */
    // public function addPayment(float $amount, string $method, array $details = []): Payment
    // {
    //     return DB::transaction(function () use ($amount, $method, $details) {
    //         $payment = $this->payments()->create([
    //             'amount' => $amount,
    //             'method' => $method,
    //             'details' => $details,
    //             'status' => 'completed',
    //             'transaction_id' => Str::uuid(),
    //             'paid_at' => now(),
    //         ]);

    //         $this->updatePaymentStatus();

    //         return $payment;
    //     });
    // }

    /**
     * إلغاء الطلب
     */
    public function cancel(string $reason = null): bool
    {
        if (!$this->is_cancellable) {
            throw new \Exception('لا يمكن إلغاء هذا الطلب');
        }

        return DB::transaction(function () use ($reason) {
            // إعادة المخزون
            foreach ($this->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }

            $this->update([
                'status' => self::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_reason' => $reason,
            ]);

            return true;
        });
    }

    /**
     * إضافة خصم للطلب
     */
    public function applyDiscount(float $amount, string $type = 'fixed', string $reason = null): void
    {
        $this->discount = $type === 'fixed' ? $amount : ($this->subtotal * $amount / 100);
        $this->calculateTotal();
        $this->save();

        // تسجيل الخصم
        $this->metadata = array_merge($this->metadata ?? [], [
            'discount_applied' => [
                'amount' => $this->discount,
                'type' => $type,
                'reason' => $reason,
                'applied_at' => now(),
            ]
        ]);

        $this->save();
    }

    /**
     * إنشاء إيصال (Receipt)
     */
    public function generateReceipt(): array
    {
        return [
            'order_number' => $this->order_number,
            'date' => $this->created_at->format('Y-m-d H:i:s'),
            'cashier' => $this->user->name,
            'type' => $this->type_name,
            'items' => $this->items->map(function ($item) {
                return [
                    'name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'subtotal' => $item->subtotal,
                ];
            }),
            'subtotal' => $this->subtotal,
            'tax' => $this->tax,
            'discount' => $this->discount,
            'total' => $this->total,
            'payments' => $this->payments->map(function ($payment) {
                return [
                    'method' => $payment->method,
                    'amount' => $payment->amount,
                ];
            }),
            'change' => $this->calculateChange(),
        ];
    }

    /**
     * حساب الباقي للعميل
     */
    public function calculateChange(): float
    {
        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');
        return max(0, $totalPaid - $this->total);
    }
}