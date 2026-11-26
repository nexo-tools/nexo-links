<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A page can be unpublished, and its address can change without breaking the
 * links already shared.
 *
 * Before this, a page existed = a page was public: the first sign-in with Nexo
 * ID put `/{a handle derived from your name}` online and in the sitemap, with no
 * way to hide it or to pick another address (H-nexolinks-03, 2026-11-24).
 *
 * - `pages.published_at`: null = unpublished (404 for visitors, the owner gets a
 *   preview). New pages start null — the column has no default on purpose, so
 *   neither the registration nor the Nexo ID provisioning has to remember it.
 * - `page_redirects`: the handles a page left behind. `/{old}` answers with a
 *   redirect to the current address until `expires_at`, and nobody else can
 *   claim it meanwhile.
 *
 * DATA PLAN (DATABASE-STANDARD.md §11): every page that exists when this runs is
 * public today, so every one of them is backfilled as published, dated by its
 * own `created_at`. The update is a query-builder write: `updated_at` is not
 * touched, so the sitemap's lastmod and the public page stay exactly as they
 * were. Idempotent: it only fills rows whose `published_at` is still null.
 *
 * ROLLBACK: down() drops the table and the column. Nothing is lost that existed
 * before: the pages go back to "existing = public", which is what they were.
 * Address changes made in between keep their new handle; only the temporary
 * redirects of the old ones disappear.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->timestamp('published_at')->nullable()->after('background_end');
        });

        DB::table('pages')
            ->whereNull('published_at')
            ->update(['published_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        Schema::create('page_redirects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            // Same length as pages.username: it is a handle that page used to have.
            $table->string('username', 30)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_redirects');

        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn('published_at');
        });
    }
};
