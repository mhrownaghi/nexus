<?php

namespace Tests\Feature\Filament;

use App\Jobs\ProcessTransferJob;
use App\Models\TransferLog;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransferLogResourceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function statusColorCases(): array
    {
        return [
            'delivered is success' => ['delivered', 'success'],
            'pending is warning' => ['pending', 'warning'],
            'failed is danger' => ['failed', 'danger'],
            'processing is info' => ['processing', 'info'],
        ];
    }

    public function test_admin_can_view_transfer_records_with_payload_and_errors_in_a_modal(): void
    {
        $this->actingAs(User::factory()->create());
        $transferLog = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-123'],
            'status' => 'failed',
            'error_message' => 'Delivery failed.',
        ]);

        $this->view('filament.transfer-log-details', [
            'payload' => json_encode($transferLog->getAttribute('payload'), JSON_PRETTY_PRINT),
            'errorMessage' => $transferLog->getAttribute('error_message'),
        ])
            ->assertSee('order-123')
            ->assertSee('Delivery failed.');

        Livewire::test('app.filament.resources.transfer-logs.pages.manage-transfer-logs')
            ->assertCanSeeTableRecords([$transferLog])
            ->assertTableActionVisible('retry_transfer', $transferLog)
            ->mountTableAction('view', $transferLog);

        $this->assertSame(
            ['order_id' => 'order-123'],
            $transferLog->refresh()->getAttribute('payload'),
        );
        $this->assertSame('Delivery failed.', $transferLog->getAttribute('error_message'));
    }

    public function test_retry_transfer_is_hidden_for_non_failed_records(): void
    {
        $this->actingAs(User::factory()->create());
        $transferLog = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-456'],
            'status' => 'pending',
        ]);

        Livewire::test('app.filament.resources.transfer-logs.pages.manage-transfer-logs')
            ->assertTableActionHidden('retry_transfer', $transferLog);
    }

    #[DataProvider('statusColorCases')]
    public function test_status_badges_use_the_expected_color(string $status, string $color): void
    {
        $this->actingAs(User::factory()->create());
        $transferLog = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-color'],
            'status' => $status,
        ]);

        $livewire = Livewire::test('app.filament.resources.transfer-logs.pages.manage-transfer-logs')
            ->assertCanSeeTableRecords([$transferLog]);

        $statusColumn = $livewire->instance()->getTable()->getColumn('status');
        $statusColumn->record($transferLog);

        $this->assertSame($color, $statusColumn->getColor($status));
    }

    public function test_status_filter_limits_records_to_the_selected_status(): void
    {
        $this->actingAs(User::factory()->create());
        $failedTransfer = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-failed'],
            'status' => 'failed',
        ]);
        $deliveredTransfer = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-delivered'],
            'status' => 'delivered',
        ]);

        Livewire::test('app.filament.resources.transfer-logs.pages.manage-transfer-logs')
            ->filterTable('status', 'failed')
            ->assertCanSeeTableRecords([$failedTransfer])
            ->assertCanNotSeeTableRecords([$deliveredTransfer]);
    }

    public function test_retry_transfer_queues_the_job_for_the_selected_failed_record(): void
    {
        Queue::fake([ProcessTransferJob::class]);
        $this->actingAs(User::factory()->create());
        $transferLog = TransferLog::query()->create([
            'source_name' => 'storefront',
            'destination_name' => 'jsonplaceholder',
            'payload' => ['order_id' => 'order-789'],
            'status' => 'failed',
            'error_message' => 'Previous failure.',
        ]);

        Livewire::test('app.filament.resources.transfer-logs.pages.manage-transfer-logs')
            ->callTableAction('retry_transfer', $transferLog)
            ->assertNotified(Notification::make()->title('Transfer queued for retry')->success());

        Queue::assertPushed(ProcessTransferJob::class, fn (ProcessTransferJob $job): bool => $job->transferUuid === (string) $transferLog->getKey());
    }
}
