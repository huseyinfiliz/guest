import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import extractText from 'flarum/common/utils/extractText';
import commonExtend from '../common/extend';
import GuestGambit from '../common/query/GuestGambit';

function approvalHelpText(): string {
  const base = extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.require_approval_help'));

  if (!app.forum.attribute<boolean>('guestApprovalAvailable')) {
    const missing = extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.require_approval_missing_extension'));

    return `${base} ${missing}`;
  }

  return base;
}

export default [
  ...commonExtend,

  new Extend.Search().gambit('users', GuestGambit),

  new Extend.Admin()
    .tab(
      () => ({
        id: 'general',
        label: app.translator.trans('huseyinfiliz-guest.admin.tabs.general'),
        icon: 'fas fa-user-secret',
      }),
      30
    )
    .tab(
      () => ({
        id: 'security',
        label: app.translator.trans('huseyinfiliz-guest.admin.tabs.security'),
        icon: 'fas fa-shield-alt',
      }),
      20
    )
    .tab(
      () => ({
        id: 'maintenance',
        label: app.translator.trans('huseyinfiliz-guest.admin.tabs.maintenance'),
        icon: 'fas fa-broom',
      }),
      10
    )
    .section(
      () => ({
        id: 'accounts',
        tab: 'general',
        label: app.translator.trans('huseyinfiliz-guest.admin.sections.accounts_title'),
        description: app.translator.trans('huseyinfiliz-guest.admin.sections.accounts_description'),
        icon: 'fas fa-users-cog',
      }),
      30
    )
    .section(
      () => ({
        id: 'rate_limiting',
        tab: 'security',
        label: app.translator.trans('huseyinfiliz-guest.admin.sections.rate_limiting_title'),
        description: app.translator.trans('huseyinfiliz-guest.admin.sections.rate_limiting_description'),
        icon: 'fas fa-tachometer-alt',
      }),
      20
    )
    .section(
      () => ({
        id: 'moderation',
        tab: 'security',
        label: app.translator.trans('huseyinfiliz-guest.admin.sections.moderation_title'),
        description: app.translator.trans('huseyinfiliz-guest.admin.sections.moderation_description'),
        icon: 'fas fa-check-double',
      }),
      10
    )
    .section(
      () => ({
        id: 'cleanup',
        tab: 'maintenance',
        label: app.translator.trans('huseyinfiliz-guest.admin.sections.cleanup_title'),
        description: app.translator.trans('huseyinfiliz-guest.admin.sections.cleanup_description'),
        icon: 'fas fa-trash-alt',
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.username',
        section: 'accounts',
        type: 'text',
        default: 'Guest',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.username_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.username_help'),
      }),
      50
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.max_posts',
        section: 'accounts',
        type: 'number',
        default: '3',
        min: 1,
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.max_posts_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.max_posts_help'),
      }),
      40
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.allow_discussions',
        section: 'accounts',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.allow_discussions_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.allow_discussions_help'),
      }),
      30
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.allow_conversion',
        section: 'accounts',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.allow_conversion_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.allow_conversion_help'),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.show_badge',
        section: 'accounts',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.show_badge_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.show_badge_help'),
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.ip_header',
        section: 'rate_limiting',
        type: 'select',
        default: 'remote_addr',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.ip_header_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.ip_header_help'),
        options: {
          remote_addr: extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.ip_header_options.remote_addr')),
          cf_connecting_ip: extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.ip_header_options.cf_connecting_ip')),
          x_forwarded_for: extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.ip_header_options.x_forwarded_for')),
        },
      }),
      30
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.rate_limit_max',
        section: 'rate_limiting',
        type: 'number',
        default: '3',
        min: 1,
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.rate_limit_max_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.rate_limit_max_help'),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.rate_limit_window',
        section: 'rate_limiting',
        type: 'number',
        default: '60',
        min: 1,
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.rate_limit_window_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.rate_limit_window_help'),
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.require_approval',
        section: 'moderation',
        type: 'boolean',
        default: '0',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.require_approval_label'),
        help: approvalHelpText(),
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.prune_enabled',
        section: 'cleanup',
        type: 'boolean',
        default: '0',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_enabled_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_enabled_help'),
      }),
      30
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.prune_days',
        section: 'cleanup',
        type: 'number',
        default: '30',
        min: 1,
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_days_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_days_help'),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-guest.prune_mode',
        section: 'cleanup',
        type: 'select',
        default: 'without_posts',
        label: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_mode_label'),
        help: app.translator.trans('huseyinfiliz-guest.admin.settings.prune_mode_help'),
        options: {
          without_posts: extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.prune_mode_options.without_posts')),
          all: extractText(app.translator.trans('huseyinfiliz-guest.admin.settings.prune_mode_options.all')),
        },
      }),
      10
    ),
];
