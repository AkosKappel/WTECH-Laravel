<?php

namespace App\Models;

use App\Support\Address;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'total_price',
        'subtotal',
        'discount',
        'discount_code',
        'status',
        'delivery_method',
        'payment_method',
        'user_id',
        ...Address::FIELDS,
        'email',
    ];

    /** Delivery methods and their descriptions, in the order the checkout shows them. */
    const DELIVERY_METHODS = [
        'Courier Delivery' => 'Delivery within 1-2 business days',
        'Personal Pickup' => 'Available immediately at our store',
        'Post Office Delivery' => 'Delivery to your local post office',
        'Parcel Locker' => 'Pick up at your convenient location',
    ];

    /** Payment methods; the ones without a description show their logo. */
    const PAYMENT_METHODS = [
        'Cash on Delivery' => 'Pay when you receive your order',
        'Bank Transfer' => 'Pay directly from your bank account',
        'Credit Card' => null,
        'Apple Pay' => null,
        'Google Pay' => null,
    ];

    const CANCELLED = 'cancelled';

    /** Statuses in the order they happen; an order can be cancelled until it is delivered. */
    const STATUSES = ['new', 'paid', 'shipped', 'delivered', self::CANCELLED];

    /** Statuses that let customers cancel the order themselves: nothing has been sent yet. */
    const CUSTOMER_CANCELLABLE = ['new', 'paid'];

    /** Badge colours (Tailwind classes) per status. */
    const STATUS_STYLES = [
        'new' => 'bg-blue-50 text-blue-700',
        'paid' => 'bg-indigo-50 text-indigo-700',
        'shipped' => 'bg-yellow-100 text-yellow-800',
        'delivered' => 'bg-green-50 text-green-700',
        'cancelled' => 'bg-gray-100 text-gray-600',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected $casts = [
        // decimal columns arrive as strings
        'total_price' => 'float',
        'subtotal' => 'float',
        'discount' => 'float',
    ];

    /**
     * Translated status, e.g. "Shipped".
     */
    public static function statusLabel($status)
    {
        return __(ucfirst($status));
    }

    /** Orders that count as sales. */
    public function scopeNotCancelled($query)
    {
        return $query->where('orders.status', '!=', self::CANCELLED);
    }

    /**
     * The statuses this order can move to: only forward, and nowhere once delivered or cancelled.
     *
     * @return string[]
     */
    public function nextStatuses(): array
    {
        return in_array($this->status, ['delivered', self::CANCELLED], true)
            ? []
            : array_slice(self::STATUSES, array_search($this->status, self::STATUSES, true) + 1);
    }

    public function isCancellableByCustomer(): bool
    {
        return in_array($this->status, self::CUSTOMER_CANCELLABLE, true);
    }

    /**
     * Move the order to another status. Cancelling returns its phones to stock and gives the
     * discount code back.
     *
     * @param  string[]  $from  statuses the change is allowed from
     * @return bool false when the order can't move there (any more)
     */
    public function changeStatus(string $status, array $from = self::STATUSES): bool
    {
        return DB::transaction(function () use ($status, $from) {
            // lock the row and look again, so two requests can't return the same stock twice
            $this->setRawAttributes(static::whereKey($this->id)->lockForUpdate()->firstOrFail()->getAttributes(), true);
            if (! in_array($this->status, $from, true) || ! in_array($status, $this->nextStatuses(), true)) {
                return false;
            }

            $this->update(['status' => $status]);
            if ($status === self::CANCELLED) {
                $this->returnToStock();
                DiscountCode::where('code', $this->discount_code)->where('used_count', '>', 0)->decrement('used_count');
            }

            return true;
        });
    }

    private function returnToStock(): void
    {
        $counts = DB::table('order_smartphone')->where('order_id', $this->id)->pluck('count', 'smartphone_id');
        // in ID order like the checkout, so the two can't block each other
        $smartphones = Smartphone::withoutGlobalScope('hideDemoProducts')->whereKey($counts->keys())
            ->orderBy('id')->lockForUpdate()->get();
        foreach ($smartphones as $smartphone) {
            // through the model, so wishlist alerts go out for phones that were sold out
            $smartphone->increment('quantity', $counts[$smartphone->id]);
        }
    }

    public function smartphones()
    {
        return $this->belongsToMany(Smartphone::class)
            ->withPivot('count', 'price')->withTimestamps();
    }

    /**
     * Order number shown to customers, e.g. ST-000042.
     *
     * @return string
     */
    public function getNumberAttribute()
    {
        return 'ST-'.str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Where the customer's name, address and e-mail for this order are: on the order itself, or on
     * the customer's record for orders placed before they were stored with it.
     */
    public function getContactAttribute(): self|User
    {
        return $this->email !== null ? $this : $this->user;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
