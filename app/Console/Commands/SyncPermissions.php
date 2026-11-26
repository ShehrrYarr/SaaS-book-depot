<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Services\Shops\ShopProvisioner;
use App\Support\Permissions\PermissionRegistry;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    protected $signature = 'bookdepot:sync-permissions';

    protected $description = 'Create new permissions and re-run provisioning for every shop (safe to run any time, e.g. after deploying)';

    public function handle(ShopProvisioner $provisioner): int
    {
        PermissionRegistry::sync();
        $this->info(count(PermissionRegistry::all()).' permissions in sync.');

        $count = 0;
        Shop::query()->orderBy('id')->each(function (Shop $shop) use ($provisioner, &$count) {
            $provisioner->provision($shop);
            $count++;
        });

        $this->info("Provisioned {$count} shop(s).");

        return self::SUCCESS;
    }
}
