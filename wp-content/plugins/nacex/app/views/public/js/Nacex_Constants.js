class Nacex_Constants {

    constructor() {
        this.metodos = ['std', 'shop', 'int', 'terc'];
    }

    IsNacex(_metodo) {
        return this.metodos.includes(_metodo);
    }

}



