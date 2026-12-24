<?php

namespace App\Http\Services;

use App\Enums\MedicalKitMovementType;
use App\Models\Company;
use App\Models\MedicalKit;
use App\Models\MedicalKitMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The medications of a company and their kardex. Every change of stock goes
 * through here, so the stock and the movements always match.
 */
class MedicalKitService
{
    /**
     * Registers a medication; the stock it starts with is its first income.
     *
     * @param  array{medication: string, presentation: string, unit: string, min_stock: int}  $attributes
     */
    public function store(Company $company, array $attributes, int $initialStock, ?User $user): MedicalKit
    {
        return DB::transaction(function () use ($company, $attributes, $initialStock, $user) {
            $kit = $company->medicalKits()->create([...$attributes, 'stock' => 0]);

            if ($initialStock > 0) {
                $this->income($kit, $initialStock, 'Stock inicial', $user);
            }

            return $kit;
        });
    }

    public function income(MedicalKit $kit, int $quantity, ?string $notes, ?User $user): MedicalKitMovement
    {
        return $this->move($kit, MedicalKitMovementType::INCOME, fn () => $quantity, $notes, $user);
    }

    /**
     * Takes units out; never more than there are.
     *
     * @param  string  $errorKey  field of the form that shows the lack of stock
     */
    public function discharge(MedicalKit $kit, int $quantity, ?string $notes, ?User $user, string $errorKey = 'quantity'): MedicalKitMovement
    {
        return $this->move($kit, MedicalKitMovementType::DISCHARGE, function (int $stock) use ($quantity, $errorKey) {
            if ($quantity > $stock) {
                throw ValidationException::withMessages([
                    $errorKey => "No hay suficiente stock: quedan {$stock}.",
                ]);
            }

            return -$quantity;
        }, $notes, $user);
    }

    /**
     * Returns units that were discharged by mistake. It is an adjustment and
     * not an income, which is what the company buys.
     */
    public function giveBack(MedicalKit $kit, int $quantity, ?string $notes, ?User $user): MedicalKitMovement
    {
        return $this->move($kit, MedicalKitMovementType::ADJUSTMENT, fn () => $quantity, $notes, $user);
    }

    /**
     * Leaves the stock at what was counted; the movement is the difference.
     */
    public function adjust(MedicalKit $kit, int $counted, ?string $notes, ?User $user): MedicalKitMovement
    {
        return $this->move($kit, MedicalKitMovementType::ADJUSTMENT, function (int $stock) use ($counted) {
            if ($counted === $stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'La cantidad contada es igual al stock: no hay nada que ajustar.',
                ]);
            }

            return $counted - $stock;
        }, $notes, $user);
    }

    /**
     * Writes the movement and the new stock together. The kit is locked, so
     * two movements at once can not start from the same stock.
     *
     * @param  callable(int): int  $change  signed change, given the current stock
     */
    private function move(MedicalKit $kit, MedicalKitMovementType $type, callable $change, ?string $notes, ?User $user): MedicalKitMovement
    {
        return DB::transaction(function () use ($kit, $type, $change, $notes, $user) {
            $locked = MedicalKit::query()->lockForUpdate()->findOrFail($kit->id);
            $quantity = $change($locked->stock);
            $balance = $locked->stock + $quantity;

            $locked->update(['stock' => $balance]);
            $kit->setAttribute('stock', $balance)->syncOriginalAttribute('stock');

            return $locked->movements()->create([
                'user_id' => $user?->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance' => $balance,
                'notes' => $notes,
            ]);
        });
    }
}
