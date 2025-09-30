-- Criar banco de dados (execute como superuser)
-- CREATE DATABASE gerenciador_boletos;

-- Conectar ao banco gerenciador_boletos e executar:

-- Criar tabela boletos
CREATE TABLE IF NOT EXISTS boletos (
    id SERIAL PRIMARY KEY,
    nome_cliente VARCHAR(255) NOT NULL,
    nome_consultor VARCHAR(255) NOT NULL,
    valor_boleto NUMERIC(10,2) NOT NULL,
    taxa_empresa NUMERIC(10,2) NOT NULL,
    comissao_consultor NUMERIC(10,2) NOT NULL,
    data_ativacao DATE NOT NULL,
    data_vencimento DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pendente' CHECK (status IN ('Pendente', 'Pago')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Criar índices para melhor performance
CREATE INDEX idx_boletos_cliente ON boletos(nome_cliente);
CREATE INDEX idx_boletos_consultor ON boletos(nome_consultor);
CREATE INDEX idx_boletos_status ON boletos(status);
CREATE INDEX idx_boletos_data_vencimento ON boletos(data_vencimento);

-- Função para atualizar updated_at automaticamente
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Trigger para atualizar updated_at
CREATE TRIGGER update_boletos_updated_at 
    BEFORE UPDATE ON boletos 
    FOR EACH ROW 
    EXECUTE FUNCTION update_updated_at_column();

-- Inserir alguns dados de exemplo
INSERT INTO boletos (nome_cliente, nome_consultor, valor_boleto, taxa_empresa, comissao_consultor, data_ativacao, data_vencimento, status) VALUES
('João Silva', 'Maria Santos', 1000.00, 150.00, 45.00, '2024-01-15', '2024-02-15', 'Pago'),
('Ana Costa', 'Pedro Oliveira', 2500.00, 375.00, 112.50, '2024-01-20', '2024-02-20', 'Pendente'),
('Carlos Pereira', 'Maria Santos', 1800.00, 270.00, 81.00, '2024-01-25', '2024-02-25', 'Pago'),
('Fernanda Lima', 'José Rodrigues', 3200.00, 480.00, 144.00, '2024-02-01', '2024-03-01', 'Pendente'),
('Roberto Alves', 'Pedro Oliveira', 1500.00, 225.00, 67.50, '2024-02-05', '2024-03-05', 'Pago');
