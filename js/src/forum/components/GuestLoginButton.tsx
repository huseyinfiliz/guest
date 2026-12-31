import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import RequestError from 'flarum/common/utils/RequestError';

const JUST_LOGGED_IN_KEY = 'huseyinfiliz-guest.justLoggedIn';

export default class GuestLoginButton extends Component {
  loading = false;

  view() {
    return (
      <Button
        className="Button GuestLogin"
        icon="fas fa-user-secret"
        loading={this.loading}
        disabled={this.loading}
        onclick={() => this.handleGuestLogin()}
      >
        {app.translator.trans('huseyinfiliz-guest.forum.login_button')}
      </Button>
    );
  }

  handleGuestLogin() {
    this.loading = true;
    m.redraw();

    app
      .request({
        method: 'POST',
        url: `${app.forum.attribute<string>('apiUrl')}/guest/login`,
        body: {},
        errorHandler: (error: RequestError) => {
          this.handleError(error);
        },
      })
      .then(() => {
        try {
          sessionStorage.setItem(JUST_LOGGED_IN_KEY, '1');
        } catch {
          // Ignore storage errors in restricted browsing modes.
        }
        window.location.reload();
      })
      .catch(() => {
        this.loading = false;
        m.redraw();
      });
  }

  handleError(error: RequestError) {
    let key = 'huseyinfiliz-guest.forum.login_error';

    if (error.status === 429) {
      key = 'huseyinfiliz-guest.forum.rate_limit_error';
    } else if (error.status === 403) {
      key = 'huseyinfiliz-guest.forum.login_disabled_error';
    }

    app.alerts.show({ type: 'error' }, app.translator.trans(key));
  }
}
