class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'produk_id';
    protected $fillable = ['gambar', 'nama', 'harga', 'warna'];

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_id', 'produk_id');
    }
}