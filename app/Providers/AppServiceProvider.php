<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AuthEventLogger;
use App\Support\PasswordPolicy;
use App\Support\RequestMenus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => PasswordPolicy::rule());
        AuthEventLogger::register();
        Gate::define('submit-request', fn (User $user, string $menu) => in_array($menu, RequestMenus::for($user), true));

        $paginateSimbu = function (string $pageName = 'page') {
            $perPage = (int) request()->query('per_page', 10);
            $perPage = in_array($perPage, [5, 10, 25, 50, 100]) ? $perPage : 10;

            /** @var Builder|BelongsToMany $this */
            return $this->paginate($perPage, ['*'], $pageName)->withQueryString();
        };
        Builder::macro('paginateSimbu', $paginateSimbu);
        // Relasi perlu macro sendiri supaya data pivot ikut terbaca.
        BelongsToMany::macro('paginateSimbu', $paginateSimbu);

        // Daftar gabungan beberapa tabel (misalnya Inbox Persetujuan) yang sudah berupa Collection.
        Collection::macro('paginateSimbu', function (): LengthAwarePaginator {
            $perPage = (int) request()->query('per_page', 10);
            $perPage = in_array($perPage, [5, 10, 25, 50, 100]) ? $perPage : 10;
            $page = LengthAwarePaginator::resolveCurrentPage();

            /** @var Collection $this */
            return (new LengthAwarePaginator($this->forPage($page, $perPage)->values(), $this->count(), $perPage, $page, ['path' => request()->url()]))->withQueryString();
        });

        // Pencarian ?q= di seluruh data. Kolom milik relasi ditulis "relasi.kolom", misalnya "vehicle.license_plate".
        Builder::macro('searchSimbu', function (array $columns): Builder {
            /** @var Builder $this */
            $term = request()->query('q');
            $term = is_string($term) ? trim($term) : '';
            if ($term === '') {
                return $this;
            }

            return $this->where(function (Builder $query) use ($columns, $term) {
                foreach ($columns as $column) {
                    $relation = Str::beforeLast($column, '.');
                    $relation === $column
                        ? $query->orWhere($column, 'like', "%{$term}%")
                        : $query->orWhereHas($relation, fn (Builder $q) => $q->where(Str::afterLast($column, '.'), 'like', "%{$term}%"));
                }
            });
        });
    }
}
