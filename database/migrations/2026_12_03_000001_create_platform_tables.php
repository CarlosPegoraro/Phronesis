<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->unique()->nullable();
            $t->string('role')->default('member')->index();
            $t->text('bio')->nullable();
            $t->string('academic_type')->nullable();
            $t->string('institution')->nullable();
            $t->string('course')->nullable();
            $t->string('education')->nullable();
            $t->string('location')->nullable();
            $t->string('lattes_url')->nullable();
            $t->string('orcid')->nullable();
            $t->string('website')->nullable();
            $t->string('avatar_path')->nullable();
            $t->boolean('searchable')->default(true);
            $t->boolean('show_location')->default(false);
            $t->boolean('notifications_enabled')->default(true);
            $t->timestamp('onboarded_at')->nullable();
            $t->timestamp('last_active_at')->nullable()->index();
            $t->timestamp('suspended_until')->nullable();
            $t->boolean('disabled')->default(false);
        });
        Schema::create('academic_areas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('academic_areas')->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('icon')->default('book');
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('user_interests', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_area_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'academic_area_id']);
        });
        foreach (['user_follows', 'user_blocks'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('target_id')->constrained('users')->cascadeOnDelete();
                $t->primary(['user_id', 'target_id']);
                $t->timestamps();
            });
        }
        Schema::create('communities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_area_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description');
            $t->text('rules')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        foreach (['community_memberships', 'community_moderators'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->foreignId('community_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->primary(['community_id', 'user_id']);
                $t->timestamps();
            });
        }
        Schema::create('community_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('description');
            $t->string('status')->default('pending');
            $t->timestamps();
        });
        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->foreignId('academic_area_id')->nullable()->constrained()->nullOnDelete();
            $t->string('language')->default('pt-BR');
            $t->timestamps();
        });
        Schema::create('authors', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('book_authors', function (Blueprint $t) {
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_id')->constrained()->cascadeOnDelete();
            $t->primary(['book_id', 'author_id']);
        });
        Schema::create('book_editions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->string('isbn')->nullable()->unique();
            $t->string('publisher')->nullable();
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('edition_number')->nullable();
            $t->string('language')->default('pt-BR');
            $t->unsignedInteger('pages')->nullable();
            $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('community_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('academic_area_id')->constrained()->restrictOnDelete();
            $t->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type')->index();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('summary')->nullable();
            $t->json('content');
            $t->text('search_text');
            $t->string('status')->default('draft')->index();
            $t->string('visibility')->default('public');
            $t->boolean('pinned')->default(false);
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
            $t->index(['status', 'visibility', 'created_at']);
        });
        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug')->unique();
        });
        Schema::create('post_tags', function (Blueprint $t) {
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['post_id', 'tag_id']);
        });
        Schema::create('post_references', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->string('author');
            $t->string('title');
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('publisher')->nullable();
            $t->string('doi')->nullable();
            $t->string('isbn')->nullable();
            $t->string('url')->nullable();
            $t->date('accessed_at')->nullable();
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $t->text('body');
            $t->boolean('accepted')->default(false);
            $t->string('status')->default('published');
            $t->timestamps();
        });
        foreach (['post_reactions', 'post_bookmarks'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->foreignId('post_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->primary(['post_id', 'user_id']);
                $t->timestamps();
            });
        }
        Schema::create('comment_reactions', function (Blueprint $t) {
            $t->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['comment_id', 'user_id']);
        });
        Schema::create('post_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('name');
            $t->string('mime');
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });
        Schema::create('book_listings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('book_id')->constrained()->restrictOnDelete();
            $t->foreignId('book_edition_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('slug')->unique();
            $t->text('description');
            $t->unsignedInteger('price_cents');
            $t->string('condition');
            $t->string('city');
            $t->char('state', 2);
            $t->boolean('pickup')->default(true);
            $t->boolean('shipping')->default(false);
            $t->string('status')->default('draft')->index();
            $t->timestamps();
            $t->index(['status', 'price_cents']);
        });
        Schema::create('book_listing_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_listing_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->timestamps();
        });
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_listing_id')->nullable()->constrained()->nullOnDelete();
            $t->string('pair_key')->unique();
            $t->timestamps();
        });
        Schema::create('conversation_participants', function (Blueprint $t) {
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->primary(['conversation_id', 'user_id']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
            $t->index(['conversation_id', 'created_at']);
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('target_type');
            $t->unsignedBigInteger('target_id');
            $t->string('reason');
            $t->text('description')->nullable();
            $t->string('status')->default('pending')->index();
            $t->text('decision')->nullable();
            $t->timestamps();
            $t->index(['target_type', 'target_id']);
        });
        Schema::create('moderation_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('action');
            $t->text('reason');
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->string('target_type');
            $t->unsignedBigInteger('target_id')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value');
            $t->timestamps();
        });
        Schema::create('legal_documents', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('version');
            $t->text('body');
            $t->boolean('requires_review')->default(true);
            $t->timestamps();
        });
        Schema::create('legal_acceptances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_document_id')->constrained()->restrictOnDelete();
            $t->string('version');
            $t->timestamp('accepted_at');
            $t->unique(['user_id', 'legal_document_id', 'version']);
        });
    }

    public function down(): void
    {
        foreach (['legal_acceptances', 'legal_documents', 'settings', 'audit_logs', 'moderation_actions', 'reports', 'notifications', 'messages', 'conversation_participants', 'conversations', 'book_listing_images', 'book_listings', 'post_attachments', 'comment_reactions', 'post_bookmarks', 'post_reactions', 'comments', 'post_references', 'post_tags', 'tags', 'posts', 'book_editions', 'book_authors', 'authors', 'books', 'community_requests', 'community_moderators', 'community_memberships', 'communities', 'user_blocks', 'user_follows', 'user_interests', 'academic_areas'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['username', 'role', 'bio', 'academic_type', 'institution', 'course', 'education', 'location', 'lattes_url', 'orcid', 'website', 'avatar_path', 'searchable', 'show_location', 'notifications_enabled', 'onboarded_at', 'last_active_at', 'suspended_until', 'disabled']);
        });
    }
};
