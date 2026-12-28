<?php

use App\Domain\Agencies\Models\Agency;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Media\Jobs\ProcessPhoto;
use App\Domain\Media\Models\Media;
use App\Domain\Media\Scanning\ClamAvScanner;
use App\Domain\Media\Scanning\Scanner;
use App\Domain\Media\Scanning\ScannerUnavailable;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('local');
    $this->country = openCountry();
});

/** A real picture with a pattern, so that its perceptual hash is not zero. */
function picture(string $name = 'a.jpg', int $seed = 1, string $append = ''): UploadedFile
{
    mt_srand($seed);
    $image = imagecreatetruecolor(900, 600);
    for ($x = 0; $x < 900; $x += 100) {
        for ($y = 0; $y < 600; $y += 75) {
            imagefilledrectangle($image, $x, $y, $x + 99, $y + 74, imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
    }
    ob_start();
    imagejpeg($image);
    $bytes = (string) ob_get_clean();
    // A comment segment stands in for metadata such as GPS position.
    $comment = 'GPS-SECRET';

    return UploadedFile::fake()->createWithContent($name, substr($bytes, 0, 2)."\xFF\xFE".pack('n', strlen($comment) + 2).$comment.substr($bytes, 2).$append);
}

function upload(Profile $profile, ?User $as = null, ?UploadedFile $file = null)
{
    return test()->actingAs($as ?? $profile->owner)->post("/account/listings/{$profile->id}/photos", ['photo' => $file ?? picture(), 'consent' => '1']);
}

function approve(Media $media): void
{
    test()->actingAs(staff(Role::Moderator))->post("/admin/photos/{$media->id}", ['decision' => 'approve'])->assertSessionHasNoErrors();
    auth()->logout();
}

it('keeps a photo private until a moderator approves it, without its metadata', function () {
    $profile = published($this->country);
    upload($profile)->assertSessionHasNoErrors();
    $media = Media::sole();

    expect($media->status)->toBe('pending')
        ->and(Storage::disk('local')->exists($media->quarantinePath()))->toBeFalse()
        ->and(Storage::disk('local')->get($media->path('large')))->not->toContain('GPS-SECRET')
        ->and(Storage::disk('local')->allFiles())->toHaveCount(3);
    $this->get($media->url())->assertOk()->assertHeader('Content-Type', 'image/webp'); // its owner
    auth()->logout();
    $this->get($media->url())->assertNotFound();
    $this->get("/listings/{$profile->slug}")->assertDontSee($media->id);

    approve($media);

    $response = $this->get($media->url())->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('public');
    $this->get("/listings/{$profile->slug}")->assertSee($media->url('large'));
    $this->get('/browse')->assertSee($media->url('thumb'));
});

it('takes the picture down with its listing', function () {
    $profile = published($this->country);
    upload($profile);
    approve(Media::sole());

    $this->country->rule->update(['enabled' => false]);

    $this->get(Media::sole()->url())->assertNotFound();
});

it('refuses malware and keeps nothing of it', function () {
    upload(listing($this->country), file: picture(append: 'EICAR'))->assertSessionHasNoErrors();

    expect(Media::sole()->status)->toBe('failed')->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('leaves a photo in encrypted quarantine while the scanner is unreachable', function () {
    app()->bind(Scanner::class, fn () => new class implements Scanner
    {
        public function isClean(string $bytes): bool
        {
            throw new ScannerUnavailable;
        }
    });
    upload(listing($this->country));
    $media = Media::sole();

    expect($media->status)->toBe('processing')
        ->and(@getimagesizefromstring(Storage::disk('local')->get($media->quarantinePath())))->toBeFalse();
    $this->get($media->url())->assertNotFound();

    $this->travel(3)->days();
    $this->artisan('media:purge');
    expect($media->fresh()->status)->toBe('failed')->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('never reports a file as clean when ClamAV is not there', function () {
    config(['media.clamav' => ['host' => '127.0.0.1', 'port' => 1]]);

    (new ClamAvScanner)->isClean('x');
})->throws(ScannerUnavailable::class);

it('rejects anything that is not an acceptable picture', function (Closure $file) {
    upload(listing($this->country), file: $file())->assertSessionHasErrors('photo');
    expect(Media::count())->toBe(0);
})->with([
    'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg onload="alert(1)"/>')],
    'html dressed as jpg' => [fn () => UploadedFile::fake()->createWithContent('a.jpg', '<html><script>1</script>')],
    'too small' => [fn () => UploadedFile::fake()->image('a.jpg', 100, 100)],
    'too many pixels' => [fn () => UploadedFile::fake()->image('a.png', 6001, 301)],
]);

it('flags a copy of someone else\'s photo', function () {
    upload(listing($this->country), file: picture(seed: 7));
    upload(listing($this->country), file: picture(seed: 7));
    upload(listing($this->country), file: picture(seed: 8));

    expect(Media::whereNotNull('duplicate_of')->count())->toBe(1);
});

it('will not let another account add, move or remove photos', function () {
    $profile = listing($this->country);
    $mine = listing($this->country);
    upload($profile);
    $media = Media::sole();
    $stranger = User::factory()->create();

    upload($profile, $stranger)->assertNotFound();
    $this->actingAs($stranger)->delete("/account/listings/{$profile->id}/photos/{$media->id}")->assertNotFound();
    // Another listing's photo cannot be reached through one's own listing.
    $this->actingAs($mine->owner)->delete("/account/listings/{$mine->id}/photos/{$media->id}")->assertNotFound();
    $this->get($media->url())->assertNotFound();
});

it('waits for the person shown to allow a photo an agency added', function () {
    $profile = published($this->country);
    $boss = member();
    $agency = Agency::query()->forceCreate(['country_id' => $this->country->id, 'name' => 'A', 'slug' => 'a', 'status' => 'approved', 'version' => 1]);
    $agency->members()->attach($boss->id, ['id' => Str::uuid7(), 'role' => 'owner']);
    $profile->forceFill(['agency_id' => $agency->id])->save();

    upload($profile, $boss)->assertSessionHasNoErrors();
    $media = Media::sole();
    approve($media);
    $this->get($media->url())->assertNotFound();

    $this->actingAs($boss)->post("/account/listings/{$profile->id}/photos/{$media->id}/allow")->assertNotFound();
    $this->actingAs($profile->owner)->post("/account/listings/{$profile->id}/photos/{$media->id}/allow")->assertRedirect();
    auth()->logout();
    $this->get($media->url())->assertOk();
});

it('locks a photo of serious concern away from everyone and closes the account', function () {
    $profile = published($this->country);
    upload($profile);
    $media = Media::sole();

    $this->actingAs(staff(Role::Moderator))->post("/admin/photos/{$media->id}", ['decision' => 'hold', 'reason' => 'Fictional concern.'])->assertSessionHasNoErrors();

    $this->get($media->url())->assertNotFound();
    expect($profile->owner->fresh()->isSuspended())->toBeTrue()
        ->and(Storage::disk('local')->exists($media->path('large')))->toBeTrue();
});

it('deletes the files of a rejected photo and says why', function () {
    $profile = listing($this->country);
    upload($profile);
    $media = Media::sole();

    $this->actingAs(staff(Role::Moderator))->post("/admin/photos/{$media->id}", ['decision' => 'reject', 'reason' => 'Face not visible.']);

    expect(Storage::disk('local')->allFiles())->toBe([]);
    $this->actingAs($profile->owner)->get("/account/listings/{$profile->id}/edit")->assertSee('Face not visible.');
});

it('processes uploads on their own queue', function () {
    Queue::fake();
    upload(listing($this->country));

    Queue::assertPushedOn('media', ProcessPhoto::class);
});
