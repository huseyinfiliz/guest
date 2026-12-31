import app from 'flarum/forum/app';
import Modal from 'flarum/common/components/Modal';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import ConvertGuestModal from './ConvertGuestModal';

export default class GuestModal extends Modal {
  static isDismissible = true;

  className() {
    return 'GuestModal Modal--small';
  }

  title() {
    return [<Icon name="fas fa-user-secret" />, ' ', app.translator.trans('huseyinfiliz-guest.forum.modal_title')];
  }

  content() {
    const rawMax = app.forum.attribute<number>('guestMaxPosts');
    const maxPosts = typeof rawMax === 'number' && rawMax > 0 ? rawMax : 3;
    const allowDiscussions = Boolean(app.forum.attribute<boolean>('guestAllowDiscussions'));
    const canConvert = Boolean(app.forum.attribute<boolean>('guestAllowConversion')) && Boolean(app.forum.attribute<boolean>('allowSignUp'));

    return (
      <div className="Modal-body">
        <p className="GuestModal-message">{app.translator.trans('huseyinfiliz-guest.forum.welcome_message', { max: maxPosts })}</p>
        {!allowDiscussions && <p className="GuestModal-note">{app.translator.trans('huseyinfiliz-guest.forum.welcome_reply_only')}</p>}
        <div className="GuestModal-actions">
          <Button className="Button Button--primary Button--block" onclick={() => this.hide()}>
            {app.translator.trans('huseyinfiliz-guest.forum.modal_understood')}
          </Button>
          {canConvert && (
            <Button className="Button Button--block" onclick={() => app.modal.show(ConvertGuestModal)}>
              {app.translator.trans('huseyinfiliz-guest.forum.create_account_button')}
            </Button>
          )}
        </div>
      </div>
    );
  }
}
