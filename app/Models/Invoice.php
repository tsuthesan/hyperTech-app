<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_no',
        'customer_id',
        'quotation_id',
        'invoice_date',
        'sub_total',
        'discount',
        'grand_total',
        'amount_paid',
        'balance_amount',
        'status',
        'print_status',
        'invoice_pdf',
        'created_by',
        'tax',
        'payment_method',
    ];

    protected $casts = [
        'invoice_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function creator(){
        return $this->belongsTo(User::class,'created_by');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_at');
    }

}
