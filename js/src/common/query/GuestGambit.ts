import app from 'flarum/common/app';
import { BooleanGambit } from 'flarum/common/query/IGambit';

export default class GuestGambit extends BooleanGambit {
  key(): string {
    return app.translator.trans('huseyinfiliz-guest.lib.gambits.users.guest.key', {}, true);
  }

  canonicalKey(): string {
    return 'guest';
  }

  filterKey(): string {
    return 'guest';
  }

  enabled(): boolean {
    return Boolean(app.session.user?.isAdmin());
  }
}
