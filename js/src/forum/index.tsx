import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Alert from 'flarum/common/components/Alert';
import Badge from 'flarum/common/components/Badge';
import Button from 'flarum/common/components/Button';
import User from 'flarum/common/models/User';
import ItemList from 'flarum/common/utils/ItemList';
import extractText from 'flarum/common/utils/extractText';
import LogInButtons from 'flarum/forum/components/LogInButtons';
import Notices from 'flarum/forum/components/Notices';
import SessionDropdown from 'flarum/forum/components/SessionDropdown';
import type Mithril from 'mithril';
import GuestLoginButton from './components/GuestLoginButton';
import ConvertGuestModal from './modals/ConvertGuestModal';
import GuestModal from './modals/GuestModal';

export { default as extend } from './extend';

const JUST_LOGGED_IN_KEY = 'huseyinfiliz-guest.justLoggedIn';
const JUST_CONVERTED_KEY = 'huseyinfiliz-guest.justConverted';

function canConvertGuest(): boolean {
  return Boolean(app.forum.attribute<boolean>('guestAllowConversion')) && Boolean(app.forum.attribute<boolean>('allowSignUp'));
}

function getGuestMaxPosts(): number {
  const rawMax = app.forum.attribute<number>('guestMaxPosts');
  if (typeof rawMax === 'number' && rawMax > 0) {
    return rawMax;
  }

  return 3;
}

app.initializers.add('huseyinfiliz-guest', () => {
  extend(LogInButtons.prototype, 'items', function (items) {
    if (app.session.user || !app.forum.attribute<boolean>('canGuestLogin')) {
      return;
    }

    items.add('guest', <GuestLoginButton />, -10);
  });

  extend(User.prototype, 'badges', function (items) {
    if (!app.forum.attribute<boolean>('guestShowBadge') || !this.isGuest()) {
      return;
    }

    items.add(
      'guest',
      <Badge type="guest" icon="fas fa-user-secret" label={extractText(app.translator.trans('huseyinfiliz-guest.forum.guest_badge'))} />,
      50
    );
  });

  extend(Notices.prototype, 'items', function (items) {
    const user = app.session.user;

    if (!user || !user.isGuest()) {
      return;
    }

    const maxPosts = getGuestMaxPosts();
    const rawCount = user.guestPostCount();
    const postCount = typeof rawCount === 'number' ? rawCount : 0;
    const remaining = Math.max(0, maxPosts - postCount);

    const controls = [];

    if (canConvertGuest()) {
      controls.push(
        <Button className="Button Button--link" onclick={() => app.modal.show(ConvertGuestModal)}>
          {app.translator.trans('huseyinfiliz-guest.forum.create_account_button')}
        </Button>
      );
    }

    items.add(
      'guestNotice',
      <Alert
        type={remaining === 0 ? 'error' : 'info'}
        dismissible={false}
        controls={controls}
        className="Alert--guestNotice"
        containerClassName="container"
      >
        {remaining === 0
          ? app.translator.trans('huseyinfiliz-guest.forum.notice_limit_reached', { max: maxPosts })
          : app.translator.trans('huseyinfiliz-guest.forum.notice_remaining', {
              remaining,
              max: maxPosts,
            })}
      </Alert>,
      98
    );
  });

  extend(SessionDropdown.prototype, 'items', function (items) {
    const user = app.session.user;

    if (!user || !user.isGuest() || !canConvertGuest()) {
      return;
    }

    items.add(
      'convertGuest',
      <Button icon="fas fa-user-plus" onclick={() => app.modal.show(ConvertGuestModal)}>
        {app.translator.trans('huseyinfiliz-guest.forum.create_account_button')}
      </Button>,
      110
    );
  });

  extend('flarum/forum/components/SettingsPage', 'accountItems', function (items: ItemList<Mithril.Children>) {
    const user = app.session.user;

    if (!user || !user.isGuest()) {
      return;
    }

    items.remove('changePassword');
    items.remove('changeEmail');

    items.add(
      'guestAccountNotice',
      <div className="GuestSettings-card">
        <p className="GuestSettings-text">{app.translator.trans('huseyinfiliz-guest.forum.settings_guest_text')}</p>
        {canConvertGuest() && (
          <Button className="Button Button--primary" icon="fas fa-user-plus" onclick={() => app.modal.show(ConvertGuestModal)}>
            {app.translator.trans('huseyinfiliz-guest.forum.create_account_button')}
          </Button>
        )}
      </div>,
      100
    );
  });

  extend(app, 'mount', () => {
    let justLoggedIn: string | null = null;
    let justConverted: string | null = null;

    try {
      justLoggedIn = sessionStorage.getItem(JUST_LOGGED_IN_KEY);
      justConverted = sessionStorage.getItem(JUST_CONVERTED_KEY);
    } catch {
      return;
    }

    if (justLoggedIn === '1' && app.session.user && app.session.user.isGuest()) {
      try {
        sessionStorage.removeItem(JUST_LOGGED_IN_KEY);
      } catch {
        // Ignore storage errors.
      }

      setTimeout(() => {
        app.modal.show(GuestModal);
      }, 250);
    }

    if (justConverted === '1' && app.session.user && !app.session.user.isGuest()) {
      try {
        sessionStorage.removeItem(JUST_CONVERTED_KEY);
      } catch {
        // Ignore storage errors.
      }

      setTimeout(() => {
        app.alerts.show({ type: 'success' }, app.translator.trans('huseyinfiliz-guest.forum.convert_success'));
      }, 250);
    }
  });
});
