<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->bigInteger('area_id')->nullable();
            $table->unique('code');
            $table->foreign('area_id')->references('id')->on('areas')->onDelete('set null');
        });

        Schema::create('religions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->boolean('plays_adzan')->default(false);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('keycloak_id')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('nip', 50)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->string('role', 30)->default('user');
            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            $table->string('marketing_name', 50)->nullable();
            $table->string('division', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->bigInteger('religion_id')->nullable();
            $table->string('last_session_key', 100)->nullable();
            $table->string('signup_status', 20)->nullable();
            $table->string('signup_note', 300)->nullable();
            $table->timestamp('signup_sent_at')->nullable();
            $table->timestamp('hr_seen_at')->nullable();
            $table->bigInteger('signup_match_id')->nullable();
            $table->json('home_parts')->nullable();
            $table->string('nip_formatted', 50)->nullable();
            $table->string('username', 100)->nullable();
            $table->timestamp('password_set_at')->nullable();
            $table->string('account_type', 20)->nullable();
            $table->unique('email');
            $table->unique('keycloak_id');
            $table->unique('marketing_name');
            $table->unique('nip');
            $table->index('role');
            $table->index('signup_status');
            $table->unique('username');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('religion_id')->references('id')->on('religions')->onDelete('set null');
            $table->foreign('signup_match_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('dashboard_waves', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);
            $table->bigInteger('user_id')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('dashboards', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->string('description', 300)->nullable();
            $table->string('embed_url', 1000);
            $table->string('thumbnail_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->string('created_by');
            $table->timestamps();
            $table->string('category', 50)->nullable();
            $table->string('maintenance_status', 10)->default('ready');
            $table->timestamp('down_since')->nullable();
            $table->bigInteger('wave_id')->nullable();
            $table->json('audience')->nullable();
            $table->foreign('wave_id')->references('id')->on('dashboard_waves')->onDelete('set null');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->nullable();
            $table->string('event', 40);
            $table->string('channel', 60)->nullable();
            $table->bigInteger('dashboard_id')->nullable();
            $table->string('subject')->nullable();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('session_key', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
            $table->index(['dashboard_id', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->unique(['event', 'session_key']);
            $table->index(['user_id', 'created_at']);
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('app_languages', function (Blueprint $table) {
            $table->string('code', 10);
            $table->string('name', 50);
            $table->timestamps();
            $table->primary('code');
        });

        Schema::create('app_text_bases', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->string('key', 100);
            $table->text('text');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['locale', 'key']);
        });

        Schema::create('app_text_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->string('key', 100);
            $table->text('text');
            $table->bigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['locale', 'key']);
            $table->foreign('locale')->references('code')->on('app_languages')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key');
            $table->text('value');
            $table->bigInteger('expiration');
            $table->index('expiration');
            $table->primary('key');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key');
            $table->string('owner');
            $table->bigInteger('expiration');
            $table->index('expiration');
            $table->primary('key');
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('alt_text', 160);
            $table->string('banner_path');
            $table->string('popup_path')->nullable();
            $table->string('bg_color', 7)->default('#062550');
            $table->string('cta_label', 30);
            $table->string('target', 20)->default('home');
            $table->bigInteger('target_id')->nullable();
            $table->json('audience');
            $table->smallInteger('priority')->default(0);
            $table->integer('version')->default(1);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('active')->default(true);
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->text('body')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->boolean('show_on_login')->default(false);
            $table->json('body_values')->nullable();
            $table->index('ends_at');
            $table->index('starts_at');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('chat_desks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('code');
        });

        Schema::create('help_topics', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 80)->nullable();
            $table->string('name_id', 80)->nullable();
            $table->string('icon', 30);
            $table->json('audience');
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('topic_id');
            $table->string('question_en', 200)->nullable();
            $table->string('question_id', 200)->nullable();
            $table->text('answer_en')->nullable();
            $table->text('answer_id')->nullable();
            $table->string('keywords', 300)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('topic_id')->references('id')->on('help_topics')->onDelete('cascade');
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('requester_id');
            $table->bigInteger('desk_id');
            $table->bigInteger('assignee_id')->nullable();
            $table->string('status', 10)->default('waiting');
            $table->bigInteger('last_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->bigInteger('help_topic_id')->nullable();
            $table->bigInteger('help_article_id')->nullable();
            $table->index(['assignee_id', 'status']);
            $table->index(['desk_id', 'status', 'last_message_at']);
            $table->primary('id');
            $table->index(['requester_id', 'last_message_at']);
            $table->foreign('assignee_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('desk_id')->references('id')->on('chat_desks');
            $table->foreign('help_article_id')->references('id')->on('help_articles')->onDelete('set null');
            $table->foreign('help_topic_id')->references('id')->on('help_topics')->onDelete('set null');
            $table->foreign('requester_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('conversation_id');
            $table->bigInteger('sender_id')->nullable();
            $table->string('kind', 10)->default('text');
            $table->text('body');
            $table->uuid('client_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique('client_id');
            $table->index(['conversation_id', 'id']);
            $table->foreign('conversation_id')->references('id')->on('chat_conversations')->onDelete('cascade');
            $table->foreign('sender_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('chat_attachments', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('message_id');
            $table->string('path');
            $table->string('thumb_path');
            $table->integer('width');
            $table->integer('height');
            $table->integer('size');
            $table->timestamp('created_at')->useCurrent();
            $table->unique('message_id');
            $table->primary('id');
            $table->foreign('message_id')->references('id')->on('chat_messages')->onDelete('cascade');
        });

        Schema::create('chat_attachment_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('attachment_id');
            $table->bigInteger('user_id')->nullable();
            $table->string('variant', 5);
            $table->string('ip', 45)->nullable();
            $table->timestamp('viewed_at')->useCurrent();
            $table->index(['attachment_id', 'viewed_at']);
            $table->index(['user_id', 'viewed_at']);
            $table->foreign('attachment_id')->references('id')->on('chat_attachments')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('chat_desk_agents', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('desk_id');
            $table->bigInteger('user_id');
            $table->boolean('is_supervisor')->default(false);
            $table->timestamps();
            $table->unique(['desk_id', 'user_id']);
            $table->index('user_id');
            $table->foreign('desk_id')->references('id')->on('chat_desks')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('chat_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('conversation_id');
            $table->string('action', 30);
            $table->bigInteger('actor_id')->nullable();
            $table->bigInteger('from_desk_id')->nullable();
            $table->bigInteger('to_desk_id')->nullable();
            $table->bigInteger('from_agent_id')->nullable();
            $table->bigInteger('to_agent_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['conversation_id', 'id']);
            $table->foreign('actor_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('conversation_id')->references('id')->on('chat_conversations')->onDelete('cascade');
            $table->foreign('from_agent_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('from_desk_id')->references('id')->on('chat_desks')->onDelete('set null');
            $table->foreign('to_agent_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('to_desk_id')->references('id')->on('chat_desks')->onDelete('set null');
        });

        Schema::create('chat_reads', function (Blueprint $table) {
            $table->uuid('conversation_id');
            $table->bigInteger('user_id');
            $table->bigInteger('last_delivered_id')->default(0);
            $table->bigInteger('last_read_id')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->primary(['conversation_id', 'user_id']);
            $table->foreign('conversation_id')->references('id')->on('chat_conversations')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('customer_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);
            $table->string('cif', 30);
            $table->string('account_no', 50)->nullable();
            $table->string('product_key', 200)->nullable();
            $table->string('currency', 10)->nullable();
            $table->decimal('amount', 22, 2)->nullable();
            $table->decimal('amount_idr', 22, 2)->nullable();
            $table->string('sales_code', 60)->nullable();
            $table->json('data');
            $table->index('cif');
            $table->index(['source', 'cif']);
        });

        Schema::create('customer_formats', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);
            $table->string('sheet', 60);
            $table->string('label', 60);
            $table->smallInteger('position')->default(0);
            $table->json('columns');
            $table->bigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique('source');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('customer_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->smallInteger('position')->default(0);
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('customer_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('path')->nullable();
            $table->string('status', 20);
            $table->json('sources')->nullable();
            $table->integer('row_count')->default(0);
            $table->integer('cif_count')->default(0);
            $table->json('report')->nullable();
            $table->json('formats')->nullable();
            $table->bigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('cif', 30);
            $table->string('name', 150);
            $table->string('branch_code', 20)->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->string('kind', 20)->nullable();
            $table->json('sales_codes');
            $table->date('opened_at')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();
            $table->unique('cif');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
        });

        Schema::create('dashboard_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('icon', 30);
            $table->string('color', 20);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('dashboard_filters', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('dashboard_id');
            $table->integer('position');
            $table->string('param_id', 50);
            $table->string('attribute', 20)->nullable();
            $table->string('unmatched', 10)->default('NO_FILTER');
            $table->boolean('user_selectable')->default(false);
            $table->string('button_label', 40)->nullable();
            $table->text('visible_positions')->nullable();
            $table->index(['dashboard_id', 'position']);
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
        });

        Schema::create('dashboard_maintainers', function (Blueprint $table) {
            $table->bigInteger('dashboard_id');
            $table->bigInteger('user_id');
            $table->timestamps();
            $table->primary(['dashboard_id', 'user_id']);
            $table->index('user_id');
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('dashboard_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('dashboard_id')->nullable();
            $table->string('dashboard_title', 80);
            $table->bigInteger('user_id')->nullable();
            $table->string('action', 20);
            $table->string('source', 10);
            $table->string('note', 300)->nullable();
            $table->timestamp('down_since')->nullable();
            $table->timestamp('created_at');
            $table->index('created_at');
            $table->index(['dashboard_id', 'created_at']);
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('dashboard_reports', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('dashboard_id');
            $table->bigInteger('user_id')->nullable();
            $table->string('reason', 30);
            $table->text('note')->nullable();
            $table->json('selections')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->bigInteger('resolved_by')->nullable();
            $table->timestamps();
            $table->bigInteger('wave_id')->nullable();
            $table->string('outcome', 12)->nullable();
            $table->index('resolved_at');
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('wave_id')->references('id')->on('dashboard_waves')->onDelete('set null');
        });

        Schema::create('dashboard_report_photos', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('report_id');
            $table->string('path');
            $table->string('thumb_path');
            $table->integer('width');
            $table->integer('height');
            $table->integer('size');
            $table->timestamp('created_at')->useCurrent();
            $table->primary('id');
            $table->unique('report_id');
            $table->foreign('report_id')->references('id')->on('dashboard_reports')->onDelete('cascade');
        });

        Schema::create('dashboard_report_photo_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('photo_id');
            $table->bigInteger('user_id')->nullable();
            $table->string('variant', 5);
            $table->string('ip', 45)->nullable();
            $table->timestamp('viewed_at')->useCurrent();
            $table->index(['photo_id', 'viewed_at']);
            $table->foreign('photo_id')->references('id')->on('dashboard_report_photos')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('dashboard_report_replies', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('report_id');
            $table->bigInteger('user_id')->nullable();
            $table->text('body');
            $table->boolean('closing')->default(false);
            $table->timestamp('created_at');
            $table->index(['report_id', 'id']);
            $table->foreign('report_id')->references('id')->on('dashboard_reports')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('dashboard_takedown_runs', function (Blueprint $table) {
            $table->date('day');
            $table->integer('dashboards_count')->default(0);
            $table->timestamp('created_at');
            $table->primary('day');
        });

        Schema::create('dashboard_views', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->bigInteger('dashboard_id');
            $table->timestamp('viewed_at')->useCurrent();
            $table->index(['user_id', 'viewed_at']);
            $table->index('viewed_at');
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('dashboard_wave_checks', function (Blueprint $table) {
            $table->bigInteger('wave_id');
            $table->bigInteger('dashboard_id');
            $table->bigInteger('user_id');
            $table->timestamp('checked_at')->nullable();
            $table->primary(['wave_id', 'dashboard_id', 'user_id']);
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('wave_id')->references('id')->on('dashboard_waves')->onDelete('cascade');
        });

        Schema::create('dashboard_wave_items', function (Blueprint $table) {
            $table->bigInteger('wave_id');
            $table->bigInteger('dashboard_id');
            $table->timestamp('opened_at')->nullable();
            $table->index('dashboard_id');
            $table->primary(['wave_id', 'dashboard_id']);
            $table->foreign('dashboard_id')->references('id')->on('dashboards')->onDelete('cascade');
            $table->foreign('wave_id')->references('id')->on('dashboard_waves')->onDelete('cascade');
        });

        Schema::create('dashboard_wave_notified', function (Blueprint $table) {
            $table->bigInteger('wave_id');
            $table->bigInteger('user_id');
            $table->primary(['wave_id', 'user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('wave_id')->references('id')->on('dashboard_waves')->onDelete('cascade');
        });

        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('token');
            $table->string('platform', 10);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique('token');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('employee_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->bigInteger('user_id')->nullable();
            $table->json('summary');
            $table->timestamp('created_at')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid');
            $table->string('connection');
            $table->string('queue');
            $table->text('payload');
            $table->text('exception');
            $table->timestamp('failed_at')->useCurrent();
            $table->index(['connection', 'queue', 'failed_at']);
            $table->unique('uuid');
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 300)->nullable();
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('group_permissions', function (Blueprint $table) {
            $table->bigInteger('group_id');
            $table->string('permission', 50);
            $table->primary(['group_id', 'permission']);
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
        });

        Schema::create('help_events', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('topic_id');
            $table->bigInteger('article_id')->nullable();
            $table->string('event', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['article_id', 'event', 'created_at']);
            $table->index(['topic_id', 'event', 'created_at']);
            $table->foreign('article_id')->references('id')->on('help_articles')->onDelete('cascade');
            $table->foreign('topic_id')->references('id')->on('help_topics')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id');
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->text('failed_job_ids');
            $table->text('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
            $table->primary('id');
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue');
            $table->text('payload');
            $table->smallInteger('attempts');
            $table->integer('reserved_at')->nullable();
            $table->integer('available_at');
            $table->integer('created_at');
            $table->index('queue');
        });

        Schema::create('login_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('hero_path')->nullable();
            $table->string('background', 7);
            $table->string('accent', 7);
            $table->string('headline', 60);
            $table->string('message', 120)->nullable();
            $table->string('date_label', 20)->nullable();
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('login_themes', function (Blueprint $table) {
            $table->id();
            $table->string('preset', 20);
            $table->bigInteger('login_template_id')->nullable();
            $table->string('name', 120)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('headline', 60)->nullable();
            $table->string('message', 120)->nullable();
            $table->string('date_label', 20)->nullable();
            $table->string('date_value', 40)->nullable();
            $table->string('background', 7)->nullable();
            $table->string('accent', 7)->nullable();
            $table->string('hero_path')->nullable();
            $table->boolean('active')->default(true);
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index('ends_at');
            $table->index('starts_at');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('login_template_id')->references('id')->on('login_templates')->onDelete('restrict');
        });

        Schema::create('office_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->bigInteger('branch_id');
            $table->timestamps();
            $table->unique('name');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });

        Schema::create('push_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            $table->string('title', 120);
            $table->text('body');
            $table->string('target', 20)->default('home');
            $table->bigInteger('target_id')->nullable();
            $table->json('audience')->nullable();
            $table->string('status', 20);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->integer('recipients_count')->default(0);
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index('kind');
            $table->index('scheduled_at');
            $table->index('status');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('push_notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('notification_id');
            $table->bigInteger('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['notification_id', 'user_id']);
            $table->index(['user_id', 'id']);
            $table->foreign('notification_id')->references('id')->on('push_notifications')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('push_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('body', 500);
            $table->string('target', 20)->default('home');
            $table->string('send_time', 5);
            $table->json('days');
            $table->json('audience');
            $table->boolean('active')->default(true);
            $table->date('last_sent_on')->nullable();
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('race_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('metric', 20);
            $table->string('filename');
            $table->integer('rows_imported');
            $table->integer('rows_skipped');
            $table->date('first_date')->nullable();
            $table->date('last_date')->nullable();
            $table->bigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->string('mode', 20)->default('replace');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('rm_workstation_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->integer('sheet_count');
            $table->integer('line_count');
            $table->integer('skipped_count')->default(0);
            $table->bigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('rm_workstation_sheets', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('upload_id');
            $table->string('name', 80);
            $table->json('columns');
            $table->integer('position');
            $table->foreign('upload_id')->references('id')->on('rm_workstation_uploads')->onDelete('cascade');
        });

        Schema::create('rm_workstation_lines', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('sheet_id');
            $table->string('sales_code', 60)->nullable();
            $table->string('nip', 40)->nullable();
            $table->json('cells');
            $table->integer('position');
            $table->index('nip');
            $table->index('sales_code');
            $table->foreign('sheet_id')->references('id')->on('rm_workstation_sheets')->onDelete('cascade');
        });

        Schema::create('sales_people', function (Blueprint $table) {
            $table->id();
            $table->string('marketing_name', 50);
            $table->string('sales_name')->nullable();
            $table->string('jabatan', 150)->nullable();
            $table->string('kode_jabatan', 50)->nullable();
            $table->timestamps();
            $table->index('kode_jabatan');
            $table->unique('marketing_name');
        });

        Schema::create('sales_volumes', function (Blueprint $table) {
            $table->id();
            $table->string('metric', 20);
            $table->string('marketing_name', 50);
            $table->date('date');
            $table->decimal('volume', 22, 2);
            $table->timestamps();
            $table->index(['metric', 'date']);
            $table->unique(['metric', 'marketing_name', 'date']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id');
            $table->bigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity');
            $table->index('last_activity');
            $table->primary('id');
            $table->index('user_id');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60);
            $table->json('value');
            $table->bigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary('key');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->bigInteger('group_id');
            $table->string('scope_type', 20)->nullable();
            $table->bigInteger('assigned_by')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'group_id']);
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('user_group_scopes', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_group_id');
            $table->bigInteger('branch_id')->nullable();
            $table->bigInteger('area_id')->nullable();
            $table->foreign('area_id')->references('id')->on('areas')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('user_group_id')->references('id')->on('user_groups')->onDelete('cascade');
        });

        Schema::create('user_positions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('job_title', 150)->nullable();
            $table->string('division', 100)->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->bigInteger('employee_import_id')->nullable();
            $table->bigInteger('changed_by')->nullable();
            $table->index(['user_id', 'started_at']);
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('employee_import_id')->references('id')->on('employee_imports')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        $now = now();

        DB::table('app_languages')->insert([
            ['code' => 'en', 'name' => 'English', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'id', 'name' => 'Bahasa Indonesia', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('chat_desks')->insert([
            ['code' => 'HELP', 'name' => 'Human Agent', 'description' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('push_reminders')->insert([
            ['title' => 'Selamat pagi, {name}', 'body' => 'Cek dashboard hari ini sebelum mulai jualan.', 'target' => 'dashboard', 'send_time' => '08:00', 'days' => '[1,2,3,4,5]', 'audience' => '{"everyone":true}', 'active' => true, 'last_sent_on' => null, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['title' => '{top_name} memimpin ranking', 'body' => 'Lihat siapa saja di atasmu dan kejar posisinya.', 'target' => 'race', 'send_time' => '10:00', 'days' => '[1,2,3,4,5]', 'audience' => '{"everyone":true}', 'active' => true, 'last_sent_on' => null, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Kamu peringkat {rank}, {name}', 'body' => '{gap} lagi untuk naik satu peringkat.', 'target' => 'race', 'send_time' => '13:00', 'days' => '[1,2,3,4,5]', 'audience' => '{"everyone":true}', 'active' => true, 'last_sent_on' => null, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('religions')->insert([
            ['name' => 'Islam', 'plays_adzan' => true, 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kristen Protestan', 'plays_adzan' => false, 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Katolik', 'plays_adzan' => false, 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hindu', 'plays_adzan' => false, 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Buddha', 'plays_adzan' => false, 'is_active' => true, 'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Khonghucu', 'plays_adzan' => false, 'is_active' => true, 'sort_order' => 6, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('user_positions');
        Schema::dropIfExists('user_group_scopes');
        Schema::dropIfExists('user_groups');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('sales_volumes');
        Schema::dropIfExists('sales_people');
        Schema::dropIfExists('rm_workstation_lines');
        Schema::dropIfExists('rm_workstation_sheets');
        Schema::dropIfExists('rm_workstation_uploads');
        Schema::dropIfExists('race_uploads');
        Schema::dropIfExists('push_reminders');
        Schema::dropIfExists('push_notification_recipients');
        Schema::dropIfExists('push_notifications');
        Schema::dropIfExists('office_aliases');
        Schema::dropIfExists('login_themes');
        Schema::dropIfExists('login_templates');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('help_events');
        Schema::dropIfExists('group_permissions');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('employee_imports');
        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('dashboard_wave_notified');
        Schema::dropIfExists('dashboard_wave_items');
        Schema::dropIfExists('dashboard_wave_checks');
        Schema::dropIfExists('dashboard_views');
        Schema::dropIfExists('dashboard_takedown_runs');
        Schema::dropIfExists('dashboard_report_replies');
        Schema::dropIfExists('dashboard_report_photo_views');
        Schema::dropIfExists('dashboard_report_photos');
        Schema::dropIfExists('dashboard_reports');
        Schema::dropIfExists('dashboard_maintenance_logs');
        Schema::dropIfExists('dashboard_maintainers');
        Schema::dropIfExists('dashboard_filters');
        Schema::dropIfExists('dashboard_categories');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('customer_uploads');
        Schema::dropIfExists('customer_groups');
        Schema::dropIfExists('customer_formats');
        Schema::dropIfExists('customer_accounts');
        Schema::dropIfExists('chat_reads');
        Schema::dropIfExists('chat_events');
        Schema::dropIfExists('chat_desk_agents');
        Schema::dropIfExists('chat_attachment_views');
        Schema::dropIfExists('chat_attachments');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('help_topics');
        Schema::dropIfExists('chat_desks');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('app_text_overrides');
        Schema::dropIfExists('app_text_bases');
        Schema::dropIfExists('app_languages');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('dashboards');
        Schema::dropIfExists('dashboard_waves');
        Schema::dropIfExists('users');
        Schema::dropIfExists('religions');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('areas');
        Schema::enableForeignKeyConstraints();
    }
};
