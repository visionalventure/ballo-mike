<?php

namespace App\Domain\Verification\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Verification\DocumentStore;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubmitIdentityCheck
{
    public function __construct(private DocumentStore $store, private RecordAudit $audit) {}

    /** @param  array<string, UploadedFile>  $files  keyed by VerificationRequest::KINDS */
    public function __invoke(User $user, array $files): VerificationRequest
    {
        if (VerificationRequest::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['id_front' => 'Your documents are already waiting to be checked.']);
        }

        $paths = [];

        try {
            foreach ($files as $kind => $file) {
                $paths[$kind] = $this->store->put($file);
            }

            return DB::transaction(function () use ($user, $paths) {
                $request = VerificationRequest::create(['user_id' => $user->id, 'documents' => $paths]);
                DB::table('consent_logs')->insert([
                    'id' => (string) Str::uuid7(), 'user_id' => $user->id, 'document' => 'identity_check',
                    'version' => 1, 'created_at' => now(),
                ]);
                ($this->audit)('verification.submitted', $request, actorId: $user->id);

                return $request;
            });
        } catch (Throwable $e) {
            $this->store->delete($paths); // never leave an image nothing points to

            throw $e;
        }
    }
}
