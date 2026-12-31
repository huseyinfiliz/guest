import app from 'flarum/forum/app';
import FormModal from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Stream from 'flarum/common/utils/Stream';
import extractText from 'flarum/common/utils/extractText';
import type Mithril from 'mithril';

const JUST_CONVERTED_KEY = 'huseyinfiliz-guest.justConverted';

export default class ConvertGuestModal extends FormModal {
  username!: Stream<string>;
  email!: Stream<string>;
  password!: Stream<string>;

  oninit(vnode: Mithril.Vnode<any, this>) {
    super.oninit(vnode);

    const currentUser = app.session.user;
    const initialUsername = currentUser ? currentUser.username() : '';

    this.username = Stream(initialUsername);
    this.email = Stream('');
    this.password = Stream('');
  }

  className() {
    return 'ConvertGuestModal Modal--small';
  }

  title() {
    return app.translator.trans('huseyinfiliz-guest.forum.convert_modal_title');
  }

  content() {
    const usernamePlaceholder = extractText(app.translator.trans('huseyinfiliz-guest.forum.convert_username_label'));
    const emailPlaceholder = extractText(app.translator.trans('huseyinfiliz-guest.forum.convert_email_label'));
    const passwordPlaceholder = extractText(app.translator.trans('huseyinfiliz-guest.forum.convert_password_label'));

    return (
      <div className="Modal-body">
        <p className="ConvertGuestModal-help">{app.translator.trans('huseyinfiliz-guest.forum.convert_modal_help')}</p>
        <div className="Form Form--centered">
          <div className="Form-group">
            <label htmlFor="guest-convert-username">{app.translator.trans('huseyinfiliz-guest.forum.convert_username_label')}</label>
            <input
              id="guest-convert-username"
              className="FormControl"
              name="username"
              type="text"
              autocomplete="username"
              placeholder={usernamePlaceholder}
              bidi={this.username}
              disabled={this.loading}
              required
            />
          </div>
          <div className="Form-group">
            <label htmlFor="guest-convert-email">{app.translator.trans('huseyinfiliz-guest.forum.convert_email_label')}</label>
            <input
              id="guest-convert-email"
              className="FormControl"
              name="email"
              type="email"
              autocomplete="email"
              placeholder={emailPlaceholder}
              bidi={this.email}
              disabled={this.loading}
              required
            />
          </div>
          <div className="Form-group">
            <label htmlFor="guest-convert-password">{app.translator.trans('huseyinfiliz-guest.forum.convert_password_label')}</label>
            <input
              id="guest-convert-password"
              className="FormControl"
              name="password"
              type="password"
              autocomplete="new-password"
              placeholder={passwordPlaceholder}
              bidi={this.password}
              disabled={this.loading}
              required
            />
          </div>
          <div className="Form-group">
            <Button className="Button Button--primary Button--block" type="submit" loading={this.loading}>
              {app.translator.trans('huseyinfiliz-guest.forum.convert_submit_button')}
            </Button>
          </div>
        </div>
      </div>
    );
  }

  onsubmit(e: SubmitEvent) {
    e.preventDefault();

    this.loading = true;
    this.alertAttrs = null;

    app
      .request({
        method: 'POST',
        url: `${app.forum.attribute<string>('apiUrl')}/guest/convert`,
        body: {
          username: this.username(),
          email: this.email(),
          password: this.password(),
        },
        errorHandler: this.onerror.bind(this),
      })
      .then(
        () => {
          try {
            sessionStorage.setItem(JUST_CONVERTED_KEY, '1');
          } catch {
            // Ignore storage errors in restricted browsing modes.
          }
          window.location.reload();
        },
        () => {
          this.loaded();
        }
      );
  }
}
